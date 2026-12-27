<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanApprovalController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | APPROVE
    |--------------------------------------------------------------------------
    */
    public function approve(Request $request, Loan $pinjaman): JsonResponse
    {
        if (!$pinjaman->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Pinjaman tidak dalam status pending.',
            ], 422);
        }

        try {
            $approved = LoanService::approveLoan($pinjaman->id, auth()->id());

            return response()->json([
                'success' => true,
                'message' => 'Pinjaman berhasil disetujui dan jadwal angsuran telah dibuat.',
                'data'    => [
                    'id'          => $approved->id,
                    'status'      => $approved->status,
                    'approved_at' => $approved->approved_at?->format('d M Y H:i'),
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal menyetujui pinjaman.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REJECT
    |--------------------------------------------------------------------------
    */
    public function reject(Request $request, Loan $pinjaman): JsonResponse
    {
        if (!$pinjaman->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Pinjaman tidak dalam status pending.',
            ], 422);
        }

        try {
            $pinjaman->update(['status' => 'rejected']);

            return response()->json([
                'success' => true,
                'message' => 'Pinjaman berhasil ditolak.',
                'data'    => ['id' => $pinjaman->id, 'status' => 'rejected'],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => config('app.debug') ? $e->getMessage() : 'Gagal menolak pinjaman.',
            ], 500);
        }
    }
}