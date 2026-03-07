<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\Savings;
use App\Models\FraudLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        return response()->json([
            'summary' => $this->summary(),
            'loan_stats' => $this->loanStats(),
            'financials' => $this->financialStats(),
            'risk' => $this->riskStats(),
            'activity' => $this->recentActivity()
        ]);
    }

    private function summary()
    {
        return [
            'total_members' => User::count(),
            'active_loans' => Loan::where('status', 'active')->count(),
            'total_savings' => Savings::sum('balance'),
            'total_loans_disbursed' => Loan::sum('amount')
        ];
    }

    private function loanStats()
    {
        return [
            'total_loans' => Loan::count(),
            'active_loans' => Loan::where('status', 'active')->count(),
            'completed_loans' => Loan::where('status', 'completed')->count(),
            'default_loans' => Loan::where('status', 'default')->count()
        ];
    }

    private function financialStats()
    {
        return [
            'total_payments' => Payment::sum('amount'),
            'monthly_payments' => Payment::whereMonth('created_at', now()->month)->sum('amount'),
            'savings_total' => Savings::sum('balance')
        ];
    }

    private function riskStats()
    {
        return [
            'fraud_flags' => FraudLog::count(),
            'high_risk_loans' => Loan::where('risk_score', '>', 70)->count(),
        ];
    }

    private function recentActivity()
    {
        return [
            'recent_loans' => Loan::latest()->take(5)->get(),
            'recent_payments' => Payment::latest()->take(5)->get(),
            'recent_members' => User::latest()->take(5)->get()
        ];
    }
}