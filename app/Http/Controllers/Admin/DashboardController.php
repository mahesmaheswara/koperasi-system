<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\CommandCenterService;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /*
    |--------------------------------------------------------------------------
    | INDEX — Render halaman dashboard
    |--------------------------------------------------------------------------
    | Data berat (chart, KPI) di-load via AJAX oleh DashboardApiController.
    | Di sini hanya pass data ringan yang dibutuhkan saat pertama kali render.
    */

    public function index(Request $request, CommandCenterService $commandCenter)
    {
        $year = (int) $request->get('year', Carbon::now()->year);

        // Data ringan untuk initial render (tidak perlu AJAX)
        $data = [
            'title'        => 'Dashboard Admin',
            'active_year'  => $year,
            'current_year' => Carbon::now()->year,
            'years'        => $this->getAvailableYears(),
            'cc'           => $commandCenter->build($year),
        ];

        return view('admin.dashboard.index', $data);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER — Daftar tahun untuk filter dropdown
    |--------------------------------------------------------------------------
    */

    private function getAvailableYears(): array
    {
        $currentYear = Carbon::now()->year;

        // Tampilkan 3 tahun ke belakang + tahun ini
        return range($currentYear - 3, $currentYear);
    }
}