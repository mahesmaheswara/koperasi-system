<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnggotaRequest;
use App\Http\Requests\UpdateAnggotaRequest;
use App\Models\FraudLog;
use App\Models\Savings;
use App\Services\Member\MemberProfileService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnggotaController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX — Halaman daftar anggota
    |--------------------------------------------------------------------------
    */
    public function index()
    {
        return view('admin.anggota.index');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW — Halaman detail anggota
    |--------------------------------------------------------------------------
    */
    public function show(User $anggota, MemberProfileService $profile)
    {
        $anggota->load('creditScore');

        $fraud = FraudLog::where('user_id', $anggota->id)->latest()->limit(20)->get();
        $data  = $profile->build($anggota);

        return view('admin.anggota.show', compact('anggota', 'data', 'fraud'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE — Tambah anggota baru
    |--------------------------------------------------------------------------
    */
    public function store(StoreAnggotaRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['role']     = $data['role'] ?? 'member';

        $anggota = User::create($data);

        // Savings & CreditScore otomatis dibuat via User model booted()

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Anggota berhasil ditambahkan.',
                'data'    => [
                    'id'    => $anggota->id,
                    'name'  => $anggota->name,
                    'email' => $anggota->email,
                    'role'  => $anggota->role,
                ],
            ], 201);
        }

        return back()->with('success', 'Anggota berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE — Edit data anggota
    |--------------------------------------------------------------------------
    */
    public function update(UpdateAnggotaRequest $request, User $anggota)
    {
        $data = $request->validated();

        // Password hanya di-update jika diisi
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $anggota->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data anggota berhasil diperbarui.',
                'data'    => [
                    'id'        => $anggota->id,
                    'name'      => $anggota->name,
                    'email'     => $anggota->email,
                    'is_active' => $anggota->is_active,
                ],
            ]);
        }

        return back()->with('success', 'Data anggota berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY — Hapus anggota (soft approach: non-aktifkan)
    |--------------------------------------------------------------------------
    */
    public function destroy(User $anggota)
    {
        // Non-aktifkan saja, jangan hard delete karena ada relasi loan & savings
        $anggota->update(['is_active' => false]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Anggota berhasil dinonaktifkan.',
            ]);
        }

        return back()->with('success', 'Anggota berhasil dinonaktifkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV
    |--------------------------------------------------------------------------
    */
    public function export(Request $request): StreamedResponse
    {
        $status = $request->get('status', 'all');

        $query = User::where('role', 'member')->with('savings');
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $users = $query->orderBy('name')->get();

        $filename = 'anggota_' . $status . '_' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($users) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM untuk Excel

            fputcsv($handle, [
                'No', 'Nama', 'Email', 'No HP', 'Status Akun',
                'Email Verified', 'Bergabung',
                'Saldo Pokok', 'Saldo Wajib', 'Saldo Sukarela', 'Total Simpanan',
            ]);

            $no = 1;
            foreach ($users as $user) {
                $balances = Savings::getBalanceByType($user->id);
                fputcsv($handle, [
                    $no++,
                    $user->name,
                    $user->email,
                    $user->no_hp ?? '-',
                    $user->status,
                    $user->email_verified_at ? 'Ya' : 'Tidak',
                    $user->created_at->format('d/m/Y'),
                    $balances['pokok'],
                    $balances['wajib'],
                    $balances['sukarela'],
                    $balances['total'],
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}