<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountVerification;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', 'min:8'],
            'no_hp'    => ['nullable', 'string', 'max:20'],
        ]);

        // Buat user dengan status pending
        $user = User::create([
            'name'               => $request->name,
            'email'              => $request->email,
            'password'           => Hash::make($request->password),
            'role'               => 'member',
            'is_active'          => false,
            'status'             => 'pending',
            'no_hp'              => $request->no_hp,
            'tanggal_bergabung'  => now()->toDateString(),
        ]);

        // Generate token verifikasi email
        $verification = AccountVerification::generateFor($user, 'email_verify');

        // Kirim email verifikasi
        Mail::to($user->email)->send(
            new \App\Mail\VerifyEmailMail($user, $verification->token)
        );

        // Notif ke semua admin
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Mail::to($admin->email)->send(
                new \App\Mail\NewMemberNotifMail($user, $admin)
            );
        }

        return redirect()->route('verification.notice')
            ->with('email', $user->email);
    }
}