<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Console\Command;

class SyncOverdueLoans extends Command
{
    protected $signature   = 'loan:sync-overdue';
    protected $description = 'Sinkronkan status angsuran & pinjaman (unpaid/partial → overdue, dan sebaliknya)';

    public function handle(): int
    {
        $count = 0;

        Loan::query()
            ->whereIn('status', [Loan::STATUS_ACTIVE, Loan::STATUS_OVERDUE])
            ->chunkById(200, function ($loans) use (&$count) {
                foreach ($loans as $loan) {
                    LoanService::syncState($loan);
                    $count++;
                }
            });

        $this->info("Status {$count} pinjaman disinkronkan.");

        return self::SUCCESS;
    }
}
