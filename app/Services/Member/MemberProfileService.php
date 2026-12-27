<?php

namespace App\Services\Member;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payment;
use App\Models\SavingProfit;
use App\Models\SavingTransaction;
use App\Models\Savings;
use App\Models\ShuDistribution;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun tampilan 360 derajat satu anggota: ringkasan utang & pelunasan,
 * rincian per pinjaman (jadwal + pembayaran + alokasi), simpanan, SHU,
 * dan timeline aktivitas gabungan. Semua uang integer rupiah.
 */
class MemberProfileService
{
    public const TIMELINE_LIMIT = 120;

    public function build(User $user): array
    {
        $loans = Loan::where('user_id', $user->id)
            ->with(['installments' => fn ($q) => $q->orderBy('installment_number')])
            ->orderByDesc('id')
            ->get();

        $payments = Payment::whereIn('loan_id', $loans->pluck('id'))
            ->with('allocations.installment:id,installment_number')
            ->orderByDesc('paid_at')->orderByDesc('id')
            ->get();

        $staff = User::whereIn('id', $payments->pluck('processed_by')->filter()->unique()
            ->merge($loans->pluck('approved_by')->filter())->unique())
            ->pluck('name', 'id');

        $savings = Savings::where('user_id', $user->id)->get()->keyBy('type');
        $txs = SavingTransaction::where('user_id', $user->id)
            ->with('savings:id,type')
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        $profits = SavingProfit::whereIn('savings_id', $savings->pluck('id'))
            ->where('status', 'distributed')->orderByDesc('distributed_at')->get();

        $shu = ShuDistribution::where('user_id', $user->id)->with('period:id,year')
            ->orderByDesc('id')->get();

        $loanRows = $loans->map(fn (Loan $l) => $this->loanRow($l, $payments->where('loan_id', $l->id), $staff));

        return [
            'debt'      => $this->debtSummary($loans, $payments),
            'loans'     => $loanRows,
            'payments'  => $payments->map(fn (Payment $p) => $this->paymentRow($p, $staff))->values(),
            'savings'   => $this->savingsSummary($savings, $txs, $profits),
            'savingTx'  => $txs->take(50)->map(fn ($t) => [
                'date' => $t->created_at, 'type' => $t->type, 'kind' => $t->savings?->type,
                'amount' => (int) round((float) $t->amount), 'description' => $t->description,
            ])->values(),
            'shu'       => $shu,
            'shuTotal'  => (int) round((float) $shu->where('status', 'paid')->sum('shu_net')),
            'timeline'  => $this->timeline($loans, $payments, $txs, $profits, $shu, $staff),
        ];
    }

    /* -------------------------------------------------------------- */

    private function debtSummary(Collection $loans, Collection $payments): array
    {
        $live = $loans->whereIn('status', [Loan::STATUS_ACTIVE, Loan::STATUS_OVERDUE]);
        $realized = $loans->whereNotIn('status', [Loan::STATUS_PENDING, Loan::STATUS_REJECTED]);

        $today = Carbon::today();
        $overdueAmount = 0; $overdueCount = 0; $penalty = 0; $maxLate = 0;
        foreach ($live as $l) {
            foreach ($l->installments as $i) {
                $penalty += (int) $i->penalty_amount;
                if ($i->status !== LoanInstallment::STATUS_PAID && $i->due_date && $i->due_date->lt($today)) {
                    $overdueCount++;
                    $overdueAmount += $this->installmentRemaining($i);
                    $maxLate = max($maxLate, (int) $i->due_date->diffInDays($today));
                }
            }
        }

        $next = null;
        foreach ($live as $l) {
            foreach ($l->installments as $i) {
                if ($i->status !== LoanInstallment::STATUS_PAID
                    && ($next === null || $i->due_date->lt($next['due']))) {
                    $next = ['loan_id' => $l->id, 'due' => $i->due_date, 'no' => $i->installment_number,
                             'amount' => $this->installmentRemaining($i)];
                }
            }
        }

        $paidInterest = 0; $paidPrincipal = 0;
        foreach ($loans as $l) {
            foreach ($l->installments as $i) {
                $paidInterest  += (int) $i->paid_interest;
                $paidPrincipal += (int) $i->paid_principal;
            }
        }

        return [
            'borrowed'        => (int) $realized->sum('principal'),
            'remaining_principal' => (int) $live->sum('remaining_principal'),
            'remaining_interest'  => (int) $live->sum('remaining_interest'),
            'remaining_total'     => (int) ($live->sum('remaining_principal') + $live->sum('remaining_interest')),
            'paid_total'      => (int) $payments->sum('amount'),
            'paid_principal'  => $paidPrincipal,
            'paid_interest'   => $paidInterest,
            'settled_total'   => (int) $payments->where('payment_type', 'early_settlement')->sum('amount'),
            'discount_total'  => (int) $loans->sum('settlement_discount'),
            'penalty_total'   => $penalty,
            'overdue_amount'  => $overdueAmount,
            'overdue_count'   => $overdueCount,
            'max_late_days'   => $maxLate,
            'next_due'        => $next,
            'count' => [
                'all'       => $loans->count(),
                'pending'   => $loans->where('status', Loan::STATUS_PENDING)->count(),
                'active'    => $loans->where('status', Loan::STATUS_ACTIVE)->count(),
                'overdue'   => $loans->where('status', Loan::STATUS_OVERDUE)->count(),
                'completed' => $loans->where('status', Loan::STATUS_COMPLETED)->count(),
                'rejected'  => $loans->where('status', Loan::STATUS_REJECTED)->count(),
            ],
        ];
    }

    private function installmentRemaining(LoanInstallment $i): int
    {
        return max(0, (int) $i->principal_amount - (int) $i->paid_principal)
             + max(0, (int) $i->interest_amount - (int) $i->paid_interest);
    }

    private function loanRow(Loan $l, Collection $payments, Collection $staff): array
    {
        $today = Carbon::today();
        $total = (int) $l->total_payable;
        $paid  = (int) $l->installments->sum(fn ($i) => (int) $i->paid_principal + (int) $i->paid_interest);

        $schedule = $l->installments->map(function (LoanInstallment $i) use ($today) {
            $remaining = $this->installmentRemaining($i);
            $late = ($i->status !== LoanInstallment::STATUS_PAID && $i->due_date && $i->due_date->lt($today))
                ? (int) $i->due_date->diffInDays($today) : 0;
            $effective = $late > 0 && $i->status !== LoanInstallment::STATUS_PAID ? 'overdue' : $i->status;

            return [
                'no' => $i->installment_number, 'due' => $i->due_date, 'status' => $effective,
                'principal' => (int) $i->principal_amount, 'interest' => (int) $i->interest_amount,
                'total' => (int) $i->principal_amount + (int) $i->interest_amount,
                'paid_principal' => (int) $i->paid_principal, 'paid_interest' => (int) $i->paid_interest,
                'penalty' => (int) $i->penalty_amount, 'remaining' => $remaining,
                'late_days' => $late, 'paid_at' => $i->paid_at,
            ];
        })->values();

        return [
            'id' => $l->id, 'status' => $l->status,
            'principal' => (int) $l->principal, 'rate' => (float) $l->interest_rate,
            'tenor' => (int) $l->tenor_months, 'total_interest' => (int) $l->total_interest,
            'total_payable' => $total, 'rounding' => (int) $l->rounding_adjustment,
            'discount' => (int) $l->settlement_discount,
            'remaining_principal' => (int) $l->remaining_principal,
            'remaining_interest'  => (int) $l->remaining_interest,
            'paid' => $paid,
            'progress' => $total > 0 ? min(100, (int) round($paid / $total * 100)) : 0,
            'installments_paid' => $l->installments->where('status', LoanInstallment::STATUS_PAID)->count(),
            'created_at' => $l->created_at, 'approved_at' => $l->approved_at,
            'approved_by' => $staff[$l->approved_by] ?? null, 'completed_at' => $l->completed_at,
            'schedule' => $schedule,
            'payments' => $payments->map(fn ($p) => $this->paymentRow($p, $staff))->values(),
        ];
    }

    private function paymentRow(Payment $p, Collection $staff): array
    {
        return [
            'id' => $p->id, 'loan_id' => $p->loan_id,
            'date' => $p->paid_at ?? $p->created_at,
            'type' => $p->payment_type, 'method' => $p->payment_method,
            'amount' => (int) $p->amount,
            'by' => $p->processed_by ? ($staff[$p->processed_by] ?? '#' . $p->processed_by) : null,
            'allocations' => $p->allocations->map(fn ($a) => [
                'no' => $a->installment?->installment_number,
                'interest' => (int) $a->interest_paid, 'principal' => (int) $a->principal_paid,
            ])->sortBy('no')->values()->all(),
        ];
    }

    private function savingsSummary(Collection $savings, Collection $txs, Collection $profits): array
    {
        $byType = [];
        foreach (Savings::TYPES as $t) {
            $s = $savings->get($t);
            $own = $s ? $txs->where('savings_id', $s->id) : collect();
            $byType[$t] = [
                'balance'   => $s ? (int) round((float) $s->balance) : 0,
                'deposit'   => (int) round((float) $own->where('type', 'deposit')->sum('amount')),
                'withdraw'  => (int) round((float) $own->where('type', 'withdrawal')->sum('amount')),
                'monthly'   => $s && $s->monthly_amount ? (int) round((float) $s->monthly_amount) : null,
                'status'    => $s?->status,
                'tx_count'  => $own->count(),
            ];
        }

        return [
            'by_type' => $byType,
            'total'   => array_sum(array_column($byType, 'balance')),
            'profit_total' => (int) round((float) $profits->sum('profit_amount')),
            'profit_count' => $profits->count(),
        ];
    }

    private function timeline(Collection $loans, Collection $payments, Collection $txs,
                              Collection $profits, Collection $shu, Collection $staff): array
    {
        $e = [];
        $add = function ($at, string $kind, string $title, string $detail = '', ?int $amount = null, ?int $sign = null, ?string $by = null) use (&$e) {
            if ($at) {
                $e[] = compact('at', 'kind', 'title', 'detail', 'amount', 'sign', 'by');
            }
        };

        foreach ($loans as $l) {
            $add($l->created_at, 'loan', "Pengajuan pinjaman #{$l->id}", "Tenor {$l->tenor_months} bulan", (int) $l->principal);
            if ($l->approved_at) {
                $add($l->approved_at, 'approve', "Pinjaman #{$l->id} disetujui", 'Jadwal angsuran dikunci', (int) $l->principal, 1, $staff[$l->approved_by] ?? null);
            }
            if ($l->status === Loan::STATUS_REJECTED) {
                $add($l->updated_at, 'reject', "Pinjaman #{$l->id} ditolak");
            }
            if ($l->completed_at) {
                $add($l->completed_at, 'done', "Pinjaman #{$l->id} lunas");
            }
        }
        foreach ($payments as $p) {
            $early = $p->payment_type === 'early_settlement';
            $add($p->paid_at ?? $p->created_at, $early ? 'settle' : 'pay',
                ($early ? 'Pelunasan dipercepat' : 'Bayar angsuran') . " pinjaman #{$p->loan_id}",
                $p->payment_method ? 'Metode: ' . $p->payment_method : '',
                (int) $p->amount, -1, $p->processed_by ? ($staff[$p->processed_by] ?? null) : null);
        }
        foreach ($txs as $t) {
            $label = ['deposit' => 'Setoran', 'withdrawal' => 'Penarikan', 'adjustment' => 'Penyesuaian'][$t->type] ?? $t->type;
            $add($t->created_at, 'saving', "{$label} simpanan " . ($t->savings?->type ?? ''),
                (string) $t->description, (int) round((float) $t->amount), $t->type === 'withdrawal' ? -1 : 1);
        }
        foreach ($profits as $pr) {
            $add($pr->distributed_at, 'profit', 'Bagi hasil simpanan', $pr->period_start?->format('M Y') . ' - ' . $pr->period_end?->format('M Y'), (int) round((float) $pr->profit_amount), 1);
        }
        foreach ($shu as $d) {
            if ($d->status === 'paid') {
                $add($d->paid_at, 'shu', 'SHU dibayarkan' . ($d->period ? ' tahun ' . $d->period->year : ''), '', (int) round((float) $d->shu_net), 1);
            }
        }

        usort($e, fn ($a, $b) => $b['at']->timestamp <=> $a['at']->timestamp);

        return array_slice($e, 0, self::TIMELINE_LIMIT);
    }
}
