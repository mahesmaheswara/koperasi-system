<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PemasukanController extends Controller
{
    public function index()
    {
        return view('admin.pemasukan.index');
    }

    public function create()
    {
        return view('admin.pemasukan.create');
    }

    public function store(Request $request)
    {
        // simpan transaksi pemasukan
    }

    public function show($id)
    {
        return view('admin.pemasukan.show', compact('id'));
    }

    public function destroy($id)
    {
        // hapus transaksi pemasukan
    }
}