<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\ShuPeriod;
use App\Models\User;
use App\Services\Ledger\LedgerBackfill;
use App\Services\Ledger\ReportService;
use App\Services\Ledger\YearEndService;
use App\Services\Loan\RepaymentService;
use App\Services\LoanService;
use App\Services\SavingService;
use App\Services\ShuService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;

/**
 * Menyiapkan database demo TERPISAH ("<nama_db>_portfolio") untuk screenshot dan dokumentasi.
 * Database utama tidak pernah dibaca maupun ditulis: koneksi dialihkan sebelum query pertama.
 */
class PortfolioDemo extends Command
{
    public const SUFFIX   = '_portfolio';
    public const ADMIN    = 'admin@demo.test';
    public const MEMBER   = 'anggota@demo.test';
    public const PASSWORD = 'demo-portfolio';

    protected $signature = 'demo:portfolio
        {--name : Hanya cetak nama database demo, tanpa mengubah apa pun}
        {--schema= : Tulis skema database demo (Markdown) ke path ini, tanpa mengisi ulang data}';

    protected $description = 'Siapkan database demo terpisah (data fiktif) untuk screenshot portofolio';

    public function handle(): int
    {
        $conn = config('database.default');
        if (! in_array($conn, ['mysql', 'mariadb'], true)) {
            $this->error("Perintah ini butuh koneksi mysql/mariadb (sekarang: {$conn}).");

            return self::FAILURE;
        }

        $base = (string) config("database.connections.{$conn}.database");
        $name = str_ends_with($base, self::SUFFIX) ? $base : $base . self::SUFFIX;
        if (! preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name)) {
            $this->error("Nama database tidak didukung: {$name}");

            return self::FAILURE;
        }

        if ($this->option('name')) {
            $this->line($name);

            return self::SUCCESS;
        }

        $this->useDemoDatabase($conn, $name);

        if ($path = $this->option('schema')) {
            file_put_contents($path, $this->schemaMarkdown($name));
            $this->info("Skema ditulis ke {$path}");

            return self::SUCCESS;
        }

        // Jangan sampai data demo mengirim email sungguhan.
        config(['mail.default' => 'log']);

        $this->info("Mengisi database demo: {$name}");
        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->accounts();
        LedgerBackfill::wipe();
        LedgerBackfill::run('auto');
        $this->shuLastYear();
        $this->today();
        $this->call('loan:sync-overdue');

        $this->newLine();
        $this->table(['Peran', 'Email', 'Password'], [
            ['Admin', self::ADMIN, self::PASSWORD],
            ['Anggota', self::MEMBER, self::PASSWORD],
        ]);

        return self::SUCCESS;
    }

    private function useDemoDatabase(string $conn, string $name): void
    {
        $c   = config("database.connections.{$conn}");
        $dsn = ! empty($c['unix_socket'])
            ? "mysql:unix_socket={$c['unix_socket']}"
            : "mysql:host={$c['host']};port={$c['port']}";
        (new PDO($dsn, $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))
            ->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        config(["database.connections.{$conn}.database" => $name, "database.connections.{$conn}.url" => null]);
        DB::purge($conn);

        $active = DB::selectOne('SELECT DATABASE() AS d')->d;
        if (strcasecmp($active, $name) !== 0) {
            throw new \RuntimeException("Koneksi mengarah ke '{$active}', bukan '{$name}'. Dibatalkan.");
        }
    }

    /** Email domain demo, akun terverifikasi, dan dua pendaftar yang menunggu persetujuan. */
    private function accounts(): void
    {
        $password = Hash::make(self::PASSWORD);

        foreach (User::orderBy('id')->get() as $u) {
            $local = strstr($u->email, '@', true);
            $u->forceFill([
                'email'             => $u->isAdmin() ? self::ADMIN : "{$local}@demo.test",
                'password'          => $password,
                'email_verified_at' => now(),
                'no_hp'             => $u->isAdmin() ? null : sprintf('0800-0000-%04d', $u->id),
                'alamat'            => $u->isAdmin() ? null : 'Alamat contoh, Demak',
                'tanggal_bergabung' => now()->subYears(2)->startOfYear(),
            ])->save();
        }
        User::where('role', 'member')->orderBy('id')->first()->update(['email' => self::MEMBER]);

        foreach (['Putri Demo', 'Galih Contoh'] as $i => $nama) {
            (new User)->forceFill([
                'name' => $nama, 'email' => 'pendaftar' . ($i + 1) . '@demo.test', 'password' => $password,
                'role' => 'member', 'is_active' => false, 'status' => 'pending', 'email_verified_at' => now(),
                'tanggal_bergabung' => now(),
            ])->save();
        }
    }

    /** Siklus RAT tahun lalu: sinkron buku besar, kalkulasi, tutup buku, bagikan. */
    private function shuLastYear(): void
    {
        $year   = now()->year - 1;
        $admin  = $this->adminId();
        $period = ShuPeriod::create([
            'year' => $year, 'period_start' => "{$year}-01-01", 'period_end' => "{$year}-12-31", 'created_by' => $admin,
        ])->refresh();

        ShuService::syncFromLedger($period);
        ShuService::calculate($period->refresh(), $admin);
        // Tutup berurutan dari tahun tertua supaya tidak ada laba lama yang menggantung di neraca.
        $first = (int) substr((string) DB::table('journals as j')->join('journal_lines as l', 'l.journal_id', '=', 'j.id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')->whereIn('a.type', ['revenue', 'expense'])->min('j.date'), 0, 4);
        for ($y = max($first, $year - 5); $y <= $year; $y++) {
            if (ReportService::plNet($y)->contains(fn ($r) => $r['credit_net'] !== 0)) {
                YearEndService::close($y, $admin);
            }
        }
        ShuService::distribute($period->refresh(), 'simpanan', $admin);
    }

    /** Beberapa transaksi hari ini lewat service asli supaya dashboard terisi. */
    private function today(): void
    {
        $admin = $this->adminId();
        $pay   = app(RepaymentService::class);

        foreach (Loan::where('status', Loan::STATUS_ACTIVE)->orderBy('id')->limit(4)->get() as $n => $loan) {
            $i = $loan->installments()->where('status', '!=', LoanInstallment::STATUS_PAID)->orderBy('installment_number')->first();
            if ($i) {
                $pay->pay($loan->id, $i->getRemainingInterest() + $i->getRemainingPrincipal(), $n % 2 ? 'transfer' : 'cash', $admin);
            }
        }

        $members = User::where('role', 'member')->where('is_active', true)->orderBy('id')->limit(4)->pluck('id');
        foreach ($members as $n => $id) {
            SavingService::deposit($id, 150_000 + 50_000 * $n, $n % 2 ? 'sukarela' : 'wajib', null, $admin);
        }
        SavingService::withdraw($members[0], 200_000, 'sukarela', null, $admin);

        $loan = LoanService::createLoan($members[3], 4_000_000, 10, 0.5);
        LoanService::approveLoan($loan->id, $admin);
    }

    private function adminId(): int
    {
        return (int) User::where('role', 'admin')->value('id');
    }

    private function schemaMarkdown(string $db): string
    {
        $skip = ['cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'migrations', 'password_reset_tokens'];
        $cols = collect(DB::select('SELECT table_name t, column_name c, column_type ty, is_nullable n, column_key k, column_default d
            FROM information_schema.columns WHERE table_schema = ? ORDER BY table_name, ordinal_position', [$db]))
            ->reject(fn ($r) => in_array($r->t, $skip, true))->groupBy('t');
        $fks = collect(DB::select('SELECT table_name t, column_name c, referenced_table_name rt FROM information_schema.key_column_usage
            WHERE table_schema = ? AND referenced_table_name IS NOT NULL', [$db]))->keyBy(fn ($r) => "{$r->t}.{$r->c}");

        $md = "# Skema Database\n\nDibuat otomatis oleh `php artisan demo:portfolio --schema=...` dari hasil migrasi. "
            . "Tabel bawaan Laravel (cache, jobs, sessions) tidak ditampilkan.\n";
        foreach ($cols as $table => $rows) {
            $md .= "\n## {$table}\n\n| Kolom | Tipe | Null | Kunci | Default | Relasi |\n|---|---|---|---|---|---|\n";
            foreach ($rows as $r) {
                $fk  = $fks->get("{$table}.{$r->c}");
                $def = $r->d === null || $r->d === 'NULL' ? '' : "`{$r->d}`";
                $md .= "| `{$r->c}` | {$r->ty} | " . ($r->n === 'YES' ? 'ya' : '') . " | {$r->k} | {$def} | " . ($fk ? $fk->rt : '') . " |\n";
            }
        }

        return $md;
    }
}
