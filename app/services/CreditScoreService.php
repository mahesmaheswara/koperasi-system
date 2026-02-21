<?php
namespace App\Services;

use App\Models\CreditScore;
use App\Models\FraudLog;

class CreditScoreService
{
    public static function applyPenalty(int $userId, int $daysLate)
    {
        $scoreChange = 0;
        if ($daysLate <= 7) $scoreChange = -5;
        elseif ($daysLate <= 30) $scoreChange = -10;

        $creditScore = CreditScore::firstOrCreate(['user_id' => $userId]);
        $creditScore->score += $scoreChange;
        $creditScore->last_updated_at = now();
        $creditScore->save();
    }

    public static function applyFraud(int $userId, string $severity, string $description, int $impactScore = 0)
    {
        $points = $severity === 'major' ? -50 : -20;

        FraudLog::create([
            'user_id' => $userId,
            'level' => $severity === 'major' ? 'major' : 'minor',
            'category' => 'other',
            'severity' => $severity,
            'description' => $description,
            'impact_score' => $impactScore
        ]);

        $creditScore = CreditScore::where('user_id', $userId)->first();
        $creditScore->score += $points;
        $creditScore->last_updated_at = now();
        $creditScore->save();
    }
}