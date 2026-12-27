<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminApprovalController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX — Daftar akun pending
    |--------------------------------------------------------------------------
    */
    public function index(): \Illuminate\View\View
    {
        $pending  = User::where('role', 'member')->where('status', 'pending')
            ->whereNotNull('email_verified_at')
            ->latest()->get();

        $all = User::where('role', 'member')
            ->latest()->paginate(20);

        $stats = [
            'pending'  => User::where('role','member')->where('status','pending')->count(),
            'active'   => User::where('role','member')->where('status','active')->count(),
            'rejected' => User::where('role','member')->where('status','rejected')->count(),
        ];

        return view('admin.akun.index', compact('pending', 'all', 'stats'));
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVE
    |--------------------------------------------------------------------------
    */
    public function approve(Request $request, User $user): JsonResponse
    {
        if (!$user->isMember()) {
            return response()->json(['success' => false, 'message' => 'Bukan akun anggota.'], 422);
        }

        $user->update([
            'status'      => 'active',
            'is_active'   => true,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        // Kirim email notifikasi ke anggota
        Mail::to($user->email)->send(
            new \App\Mail\AccountApprovedMail($user)
        );

        return response()->json([
            'success' => true,
            'message' => "Akun {$user->name} berhasil disetujui.",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | REJECT
    |--------------------------------------------------------------------------
    */
    public function reject(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if (!$user->isMember()) {
            return response()->json(['success' => false, 'message' => 'Bukan akun anggota.'], 422);
        }

        $user->update([
            'status'           => 'rejected',
            'is_active'        => false,
            'rejection_reason' => $request->reason,
        ]);

        Mail::to($user->email)->send(
            new \App\Mail\AccountRejectedMail($user, $request->reason)
        );

        return response()->json([
            'success' => true,
            'message' => "Akun {$user->name} ditolak.",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD (admin reset untuk anggota)
    |--------------------------------------------------------------------------
    */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => bcrypt($request->password)]);

        Mail::to($user->email)->send(
            new \App\Mail\PasswordResetByAdminMail($user, $request->password)
        );

        return response()->json([
            'success' => true,
            'message' => "Password {$user->name} berhasil direset dan email notifikasi dikirim.",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TOGGLE ACTIVE (suspend/unsuspend)
    |--------------------------------------------------------------------------
    */
    public function toggleActive(User $user): JsonResponse
    {
        if ($user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Tidak bisa suspend akun admin.'], 422);
        }

        $user->update(['is_active' => !$user->is_active]);

        return response()->json([
            'success' => true,
            'message' => $user->is_active
                ? "{$user->name} diaktifkan kembali."
                : "{$user->name} disuspend.",
            'is_active' => $user->is_active,
        ]);
    }
}