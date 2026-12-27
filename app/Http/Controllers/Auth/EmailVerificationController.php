<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    // Halaman "cek email kamu"
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->hasVerifiedEmail()) {
            return redirect()->route($request->user()->getRedirectRoute());
        }
        return view('auth.verify-email');
    }

    // Klik link dari email
    public function verify(Request $request, string $token): RedirectResponse
    {
        $verification = AccountVerification::where('token', $token)
            ->where('type', 'email_verify')
            ->whereNull('verified_at')
            ->first();

        if (!$verification) {
            return redirect()->route('login')
                ->with('error', 'Link verifikasi tidak valid atau sudah digunakan.');
        }

        if ($verification->isExpired()) {
            return redirect()->route('verification.notice')
                ->with('error', 'Link verifikasi sudah kedaluwarsa. Minta kirim ulang.');
        }

        $user = $verification->user;

        // Tandai email sudah diverifikasi
        $user->markEmailAsVerified();
        $verification->update(['verified_at' => now()]);

        // Jika status masih pending → arahkan ke halaman tunggu approval
        if ($user->isPending()) {
            return redirect()->route('pending.approval')
                ->with('success', 'Email berhasil diverifikasi! Tunggu persetujuan admin.');
        }

        // Jika sudah active (admin approve sebelum klik link) → langsung login
        auth()->login($user);
        return redirect()->route('member.dashboard');
    }

    // Kirim ulang email verifikasi
    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('email') ?? $request->input('email');

        $user = \App\Models\User::where('email', $email)->first();

        if (!$user || $user->hasVerifiedEmail()) {
            return back()->with('info', 'Email sudah terverifikasi atau tidak ditemukan.');
        }

        $verification = AccountVerification::generateFor($user, 'email_verify');

        \Illuminate\Support\Facades\Mail::to($user->email)->send(
            new \App\Mail\VerifyEmailMail($user, $verification->token)
        );

        return back()->with('success', 'Email verifikasi berhasil dikirim ulang.');
    }
}