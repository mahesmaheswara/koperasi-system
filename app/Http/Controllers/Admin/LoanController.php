<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\Request;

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
                        'principal' => (float) $loan->principal,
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
}