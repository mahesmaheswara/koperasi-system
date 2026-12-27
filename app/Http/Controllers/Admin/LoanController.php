<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX — Halaman daftar pinjaman
    |--------------------------------------------------------------------------
    */
    public function index()
    {
        return view('admin.pinjaman.index');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW — Halaman detail pinjaman
    |--------------------------------------------------------------------------
    */
    public function show(Loan $pinjaman)
    {
        $pinjaman->load([
            'user:id,name,email',
            'installments' => fn($q) => $q->orderBy('installment_number'),
            'payments'     => fn($q) => $q->orderBy('payment_date', 'desc')->with('installment'),
        ]);

        $summary = [
            'total_installments' => $pinjaman->installments->count(),
            'paid'               => $pinjaman->installments->where('status', 'paid')->count(),
            'unpaid'             => $pinjaman->installments->whereIn('status', ['unpaid', 'partial'])->count(),
            'overdue'            => $pinjaman->installments->where('status', 'overdue')->count(),
            'total_paid_amount'  => $pinjaman->payments->sum('amount'),
        ];

        return view('admin.pinjaman.show', compact('pinjaman', 'summary'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE — Buat pinjaman baru
    |--------------------------------------------------------------------------
    */
    public function store(StoreLoanRequest $request)
    {
        try {
            $data = $request->validatedData();

            $loan = LoanService::createLoan(
                userId:       $data['user_id'],
                amount:       $data['principal'],
                tenorMonths:  $data['tenor_months'],
                interestRate: $data['interest_rate'],
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pinjaman berhasil dibuat dan menunggu persetujuan.',
                    'data'    => [
                        'id'        => $loan->id,
                        'status'    => $loan->status,
                        'principal' => (int) $loan->principal,
                    ],
                ], 201);
            }

            return back()->with('success', 'Pinjaman berhasil dibuat.');

        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => config('app.debug') ? $e->getMessage() : 'Gagal membuat pinjaman.',
                ], 500);
            }
            return back()->withErrors(['error' => 'Gagal membuat pinjaman.']);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SIMULATE — hitung jadwal di server (sumber tunggal, dipakai form buat pinjaman)
    |--------------------------------------------------------------------------
    */
    public function simulate(Request $request): JsonResponse
    {
        $v = $request->validate([
            'principal'     => ['required', 'integer', 'min:1', 'max:100000000'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tenor_months'  => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $s = LoanService::simulate((int) $v['principal'], (float) $v['interest_rate'], (int) $v['tenor_months']);

        return response()->json([
            'success' => true,
            'data'    => [
                'tenor_months'        => (int) $v['tenor_months'],
                'total_interest'      => $s['total_interest'],
                'total_payable'       => $s['total_payable'],
                'rounding_adjustment' => $s['rounding_adjustment'],
                'first_installment'   => $s['first_installment'],
                'regular_installment' => $s['regular_installment'],
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT — Halaman cetak jadwal angsuran (tanpa layout)
    |--------------------------------------------------------------------------
    */
    public function print(Loan $pinjaman)
    {
        $pinjaman->load([
            'user:id,name,email',
            'installments' => fn($q) => $q->orderBy('installment_number'),
        ]);

        return view('admin.pinjaman.print', compact('pinjaman'));
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT CSV
    |--------------------------------------------------------------------------
    */
    public function export(Request $request): StreamedResponse
    {
        $status = $request->get('status', 'all');

        $query = Loan::with(['user', 'installments']);
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $loans = $query->latest()->get();

        $filename = 'pinjaman_' . $status . '_' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($loans) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'No', 'Nama Anggota', 'Email',
                'Jumlah Pinjaman', 'Tenor', 'Bunga (%)',
                'Sisa Pokok', 'Sisa Bunga', 'Total Sisa',
                'Status', 'Disetujui', 'Total Angsuran', 'Sudah Dibayar',
            ]);

            $no = 1;
            foreach ($loans as $loan) {
                $paid  = $loan->installments->where('status', 'paid')->count();
                $total = $loan->installments->count();
                fputcsv($handle, [
                    $no++,
                    $loan->user?->name  ?? '-',
                    $loan->user?->email ?? '-',
                    $loan->principal,
                    $loan->tenor_months . ' bulan',
                    $loan->interest_rate,
                    $loan->remaining_principal,
                    $loan->remaining_interest,
                    $loan->remaining_principal + $loan->remaining_interest,
                    $loan->status,
                    $loan->approved_at?->format('d/m/Y') ?? '-',
                    $total,
                    $paid,
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}