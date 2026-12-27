<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Admin nyasar ke member → redirect dashboard admin
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Email belum diverifikasi
        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        // Akun pending (belum diapprove admin)
        if ($user->isPending()) {
            return redirect()->route('pending.approval');
        }

        // Akun ditolak
        if ($user->isRejected()) {
            Auth::logout();
            return redirect()->route('login')
                ->with('error', 'Akun Anda ditolak. Hubungi admin koperasi untuk informasi lebih lanjut.');
        }

        // Akun suspended (is_active = false tapi status = active)
        if (!$user->is_active) {
            Auth::logout();
            return redirect()->route('login')
                ->with('error', 'Akun Anda sedang disuspend. Hubungi admin koperasi.');
        }

        return $next($request);
    }
}