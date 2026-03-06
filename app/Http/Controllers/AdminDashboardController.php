<?php

use App\Http\Controllers\Controller;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // KPI
        $totalMembers = Member::count();
        $totalSavings = Saving::sum('amount');
        $totalLoans   = Loan::where('status','approved')->sum('amount');

        // Top 5 placeholder (logic nanti kita isi kompleks)
        $topMembers = Member::limit(5)->get();
        $topSavings = Saving::latest()->limit(5)->get();
        $topLoans   = Loan::latest()->limit(5)->get();

        return view('admin.dashboard.index', compact(
            'totalMembers',
            'totalSavings',
            'totalLoans',
            'topMembers',
            'topSavings',
            'topLoans'
        ));
    }
}
