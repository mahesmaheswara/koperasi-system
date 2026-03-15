<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PengeluaranController extends Controller
{
    public function index()
    {
        return view('admin.pengeluaran.index');
    }

    public function create()
    {
        return view('admin.pengeluaran.create');
    }

    public function store(Request $request)
    {
        // simpan data pengeluaran
    }

    public function show($id)
    {
        return view('admin.pengeluaran.show', compact('id'));
    }

    public function destroy($id)
    {
        // hapus data pengeluaran
    }
}