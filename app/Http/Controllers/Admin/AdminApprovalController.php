<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminApprovalController extends Controller
{
    public function approve(Request $request, User $anggota): JsonResponse
    {
        if (!$anggota->isMember()) {
            return response()->json(['success' => false, 'message' => 'Bukan akun anggota.'], 422);
        }

        $anggota->update([
            'status'      => 'active',
            'is_active'   => true,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        Mail::to($anggota->email)->send(new \App\Mail\AccountApprovedMail($anggota));

        return response()->json([
            'success' => true,
            'message' => "Akun {$anggota->name} berhasil disetujui.",
        ]);
    }

    public function reject(Request $request, User $anggota): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if (!$anggota->isMember()) {
            return response()->json(['success' => false, 'message' => 'Bukan akun anggota.'], 422);
        }

        $anggota->update([
            'status'           => 'rejected',
            'is_active'        => false,
            'rejection_reason' => $request->reason,
        ]);

        Mail::to($anggota->email)->send(new \App\Mail\AccountRejectedMail($anggota, $request->reason));

        return response()->json([
            'success' => true,
            'message' => "Akun {$anggota->name} ditolak.",
        ]);
    }

    public function resetPassword(Request $request, User $anggota): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $anggota->update(['password' => bcrypt($request->password)]);

        Mail::to($anggota->email)->send(new \App\Mail\PasswordResetByAdminMail($anggota, $request->password));

        return response()->json([
            'success' => true,
            'message' => "Password {$anggota->name} berhasil direset dan email notifikasi dikirim.",
        ]);
    }

    public function toggleActive(User $anggota): JsonResponse
    {
        if ($anggota->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Tidak bisa suspend akun admin.'], 422);
        }

        $anggota->update(['is_active' => !$anggota->is_active]);

        return response()->json([
            'success'   => true,
            'message'   => $anggota->is_active
                ? "{$anggota->name} diaktifkan kembali."
                : "{$anggota->name} disuspend.",
            'is_active' => $anggota->is_active,
        ]);
    }
}
