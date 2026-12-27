<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Journal;
use App\Models\ShuPeriod;
use App\Services\Ledger\LedgerException;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\ReportService;
use App\Services\Ledger\YearEndService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class PembukuanController extends Controller
{
    public function index(): View
    {
        $neraca = ReportService::neraca();

        return view('admin.pembukuan.index', [
            'neraca'  => $neraca,
            'recon'   => ReportService::rekonsiliasi(),
            'stat'    => [
                'kas'      => ReportService::balance('kas') + ReportService::balance('bank'),
                'piutang'  => ReportService::balance('piutang_pinjaman') - ReportService::balance('piutang_angsuran'),
                'simpanan' => ReportService::balance('simpanan_pokok') + ReportService::balance('simpanan_wajib') + ReportService::balance('simpanan_sukarela'),
                'shu'      => $neraca['shu_berjalan'],
            ],
            'recent'  => Journal::withSum('lines as total', 'debit')->orderByDesc('date')->orderByDesc('id')->limit(8)->get(),
            'fiscalYears' => FiscalYear::orderByDesc('year')->get(),
            'journals'=> Journal::count(),
        ]);
    }

    public function jurnal(Request $request): View
    {
        $journals = Journal::query()->withSum('lines as total', 'debit')
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->to))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('description', 'like', '%' . $request->q . '%')
                ->orWhere('number', 'like', '%' . $request->q . '%')))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.pembukuan.jurnal', ['journals' => $journals, 'types' => Journal::TYPES]);
    }

    public function create(): View
    {
        return view('admin.pembukuan.create', [
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'types'    => array_intersect_key(Journal::TYPES, array_flip(['BKM', 'BKK', 'JU', 'OPEN'])),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'              => ['required', 'in:BKM,BKK,JU,OPEN'],
            'date'              => ['required', 'date'],
            'description'       => ['required', 'string', 'max:255'],
            'cash'              => ['nullable', 'in:kas,bank'],
            'account'           => ['nullable', 'string', 'max:20'],
            'amount'            => ['nullable', 'integer', 'min:1'],
            'lines'             => ['nullable', 'array', 'max:40'],
            'lines.*.account'   => ['nullable', 'string', 'max:20'],
            'lines.*.debit'     => ['nullable', 'integer', 'min:0'],
            'lines.*.credit'    => ['nullable', 'integer', 'min:0'],
        ], [
            'amount.integer' => 'Nominal harus bilangan bulat (rupiah, tanpa desimal).',
            'lines.*.debit.integer' => 'Debit harus bilangan bulat.',
            'lines.*.credit.integer' => 'Kredit harus bilangan bulat.',
        ]);

        try {
            if (in_array($data['type'], ['BKM', 'BKK'], true)) {
                if (empty($data['account']) || empty($data['amount'])) {
                    throw new LedgerException('Akun lawan dan nominal wajib diisi.');
                }
                $counter = LedgerService::account($data['account']);
                if (in_array($counter->key, ['kas', 'bank'], true)) {
                    throw new LedgerException('Akun lawan tidak boleh akun kas/bank.');
                }
                $cash  = $data['cash'] ?? 'kas';
                $lines = $data['type'] === 'BKM'
                    ? [['account' => $cash, 'debit' => $data['amount']], ['account' => $counter->code, 'credit' => $data['amount']]]
                    : [['account' => $counter->code, 'debit' => $data['amount']], ['account' => $cash, 'credit' => $data['amount']]];
            } else {
                $lines = collect($data['lines'] ?? [])
                    ->filter(fn ($l) => ! empty($l['account']))
                    ->map(fn ($l) => ['account' => $l['account'], 'debit' => (int) ($l['debit'] ?? 0), 'credit' => (int) ($l['credit'] ?? 0)])
                    ->values()->all();
            }

            $journal = LedgerService::post([
                'date'        => $data['date'],
                'type'        => $data['type'],
                'description' => $data['description'],
                'created_by'  => auth()->id(),
                'lines'       => $lines,
            ]);
        } catch (LedgerException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pembukuan.show', $journal)->with('success', "Jurnal {$journal->number} berhasil dicatat.");
    }

    public function show(Journal $journal): View
    {
        $journal->load('lines.account', 'creator');

        return view('admin.pembukuan.show', [
            'journal'    => $journal,
            'reversed'   => $journal->isReversed(),
            'reversalOf' => $journal->reversal_of ? Journal::find($journal->reversal_of) : null,
        ]);
    }

    public function reverse(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:150']]);

        try {
            $reversal = LedgerService::reverse($journal, $data['reason'], auth()->id());
        } catch (LedgerException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pembukuan.show', $reversal)->with('success', "Jurnal pembalik {$reversal->number} dibuat.");
    }

    public function bukuBesar(Request $request): View
    {
        $accounts = Account::orderBy('code')->get();
        $account  = $request->filled('account') ? $accounts->firstWhere('code', $request->account) : null;
        $account ??= $accounts->firstWhere('key', 'kas') ?? $accounts->first();
        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        return view('admin.pembukuan.buku-besar', [
            'accounts' => $accounts,
            'report'   => ReportService::bukuBesar($account, $from, $to),
            'from'     => $from,
            'to'       => $to,
        ]);
    }

    public function neraca(Request $request): View
    {
        $asOf = $request->input('as_of', now()->toDateString());

        return view('admin.pembukuan.neraca', ['n' => ReportService::neraca($asOf), 'asOf' => $asOf]);
    }

    public function neracaSaldo(Request $request): View
    {
        return view('admin.pembukuan.neraca-saldo', ['tb' => ReportService::trialBalance($request->input('as_of', now()->toDateString()))]);
    }

    public function labaRugi(Request $request): View
    {
        $year = (int) $request->input('year', now()->year);

        return view('admin.pembukuan.laba-rugi', [
            'year'      => $year,
            'phu'       => ReportService::labaRugi($year),
            'fy'        => FiscalYear::where('year', $year)->first(),
            'shuPeriod' => ShuPeriod::where('year', $year)->first(),
        ]);
    }

    public function tutupBuku(Request $request): RedirectResponse
    {
        $year = (int) $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2100']])['year'];

        try {
            $j = YearEndService::close($year, auth()->id());
        } catch (LedgerException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pembukuan.laba-rugi', ['year' => $year])->with('success', "Tahun buku {$year} ditutup ({$j->number}).");
    }

    public function bukaBuku(Request $request): RedirectResponse
    {
        $year = (int) $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2100']])['year'];

        try {
            YearEndService::reopen($year, auth()->id());
        } catch (LedgerException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pembukuan.laba-rugi', ['year' => $year])->with('success', "Tahun buku {$year} dibuka kembali.");
    }

    public function rekonsiliasi(): View
    {
        return view('admin.pembukuan.rekonsiliasi', ['recon' => ReportService::rekonsiliasi()]);
    }
}
