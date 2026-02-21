<?php
namespace App\Services;

use App\Models\FraudLog;

class FraudLogService
{
    public static function log(int $userId, ?int $loanId, string $action, string $reason)
    {
        FraudLog::create([
            'user_id' => $userId,
            'loan_id' => $loanId,
            'level' => 'minor',
            'description' => "{$action}: {$reason}"
        ]);
    }
}