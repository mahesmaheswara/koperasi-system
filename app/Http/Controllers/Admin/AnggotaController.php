<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnggotaRequest;
use App\Http\Requests\UpdateAnggotaRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AnggotaController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX — Halaman daftar anggota
    |--------------------------------------------------------------------------
    */
    public function index()
    {
        return view('admin.anggota.index');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW — Halaman detail anggota
    |--------------------------------------------------------------------------
    */
    public function show(User $anggota)
    {
        // Eager load semua relasi yang dibutuhkan di halaman detail
        $anggota->load([
            'savings',
            'loans' => fn($q) => $q->orderBy('created_at', 'desc'),
            'loans.installments',
            'creditScore',
        ]);

        // Summary stat untuk stat cards
        $loanSummary = [
            'total'     => $anggota->loans->count(),
            'active'    => $anggota->loans->whereIn('status', ['active', 'overdue'])->count(),
            'overdue'   => $anggota->loans->where('status', 'overdue')->count(),
            'completed' => $anggota->loans->where('status', 'completed')->count(),
            'pending'   => $anggota->loans->where('status', 'pending')->count(),
        ];

        return view('admin.anggota.show', compact('anggota', 'loanSummary'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE — Tambah anggota baru
    |--------------------------------------------------------------------------
    */
    public function store(StoreAnggotaRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['role']     = $data['role'] ?? 'member';

        $anggota = User::create($data);

        // Savings & CreditScore otomatis dibuat via User model booted()

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Anggota berhasil ditambahkan.',
                'data'    => [
                    'id'    => $anggota->id,
                    'name'  => $anggota->name,
                    'email' => $anggota->email,
                    'role'  => $anggota->role,
                ],
            ], 201);
        }

        return back()->with('success', 'Anggota berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE — Edit data anggota
    |--------------------------------------------------------------------------
    */
    public function update(UpdateAnggotaRequest $request, User $anggota)
    {
        $data = $request->validated();

        // Password hanya di-update jika diisi
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $anggota->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data anggota berhasil diperbarui.',
                'data'    => [
                    'id'        => $anggota->id,
                    'name'      => $anggota->name,
                    'email'     => $anggota->email,
                    'is_active' => $anggota->is_active,
                ],
            ]);
        }

        return back()->with('success', 'Data anggota berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY — Hapus anggota (soft approach: non-aktifkan)
    |--------------------------------------------------------------------------
    */
    public function destroy(User $anggota)
    {
        // Non-aktifkan saja, jangan hard delete karena ada relasi loan & savings
        $anggota->update(['is_active' => false]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Anggota berhasil dinonaktifkan.',
            ]);
        }

        return back()->with('success', 'Anggota berhasil dinonaktifkan.');
    }
}