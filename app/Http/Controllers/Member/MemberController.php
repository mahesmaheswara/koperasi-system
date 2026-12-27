<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\Savings;
use App\Models\SavingTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;

class MemberController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */
    public function dashboard()
    {
        $user = Auth::user();

        $balances = Savings::getBalanceByType($user->id);

        $activeLoan = Loan::where('user_id', $user->id)
            ->whereIn('status', ['active', 'overdue'])
            ->with('installments')
            ->latest()
            ->first();

        $nextInstallment = null;
        if ($activeLoan) {
            $nextInstallment = $activeLoan->installments()
                ->whereIn('status', ['unpaid', 'overdue'])
                ->orderBy('due_date')
                ->first();
        }

        $recentTransactions = SavingTransaction::whereHas('savings', fn($q) =>
            $q->where('user_id', $user->id)
        )
        ->with('savings')
        ->latest()
        ->take(5)
        ->get();

        return view('member.dashboard', compact(
            'user', 'balances', 'activeLoan',
            'nextInstallment', 'recentTransactions'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPANAN
    |--------------------------------------------------------------------------
    */
    public function simpanan()
    {
        $user     = Auth::user();
        $balances = Savings::getBalanceByType($user->id);

        $transactions = SavingTransaction::whereHas('savings', fn($q) =>
            $q->where('user_id', $user->id)
        )
        ->with('savings')
        ->latest()
        ->paginate(15);

        return view('member.simpanan', compact('user', 'balances', 'transactions'));
    }

    /*
    |--------------------------------------------------------------------------
    | PINJAMAN
    |--------------------------------------------------------------------------
    */
    public function pinjaman()
    {
        $user = Auth::user();

        $loans = Loan::where('user_id', $user->id)
            ->with('installments')
            ->latest()
            ->get();

        return view('member.pinjaman', compact('user', 'loans'));
    }

    public function pinjamanDetail(Loan $loan)
    {
        // Pastikan pinjaman milik user yang login
        abort_if($loan->user_id !== Auth::id(), 403);

        $loan->load('installments');

        return view('member.pinjaman-detail', compact('loan'));
    }

    /*
    |--------------------------------------------------------------------------
    | PROFILE — GET
    |--------------------------------------------------------------------------
    */
    public function profile()
    {
        return view('member.profile', ['user' => Auth::user()]);
    }

    /*
    |--------------------------------------------------------------------------
    | PROFILE — UPDATE
    |--------------------------------------------------------------------------
    */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = Auth::user();

        $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'no_hp'         => ['nullable', 'string', 'max:20'],
            'alamat'        => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date'],
        ]);

        $user->update([
            'name'          => $request->name,
            'no_hp'         => $request->no_hp,
            'alamat'        => $request->alamat,
            'tanggal_lahir' => $request->tanggal_lahir,
        ]);

        return response()->json(['success' => true, 'message' => 'Profil berhasil diperbarui.']);
    }

    /*
    |--------------------------------------------------------------------------
    | GANTI PASSWORD
    |--------------------------------------------------------------------------
    */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->password_lama, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        $user->update(['password' => Hash::make($request->password_baru)]);

        return response()->json(['success' => true, 'message' => 'Password berhasil diubah.']);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();

        // Hapus avatar lama jika ada
        if ($user->avatar && \Storage::disk('public')->exists($user->avatar)) {
            \Storage::disk('public')->delete($user->avatar);
        }

        // Simpan avatar baru
        $path = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'avatar_url' => $user->getAvatarUrl(),
        ]);
    }
}