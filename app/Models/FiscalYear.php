<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FiscalYear extends Model
{
    protected $fillable = ['year', 'status', 'closed_at', 'closed_by', 'closing_journal_id'];

    protected $casts = ['closed_at' => 'datetime'];

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public static function isYearClosed(int $year): bool
    {
        return self::where('year', $year)->where('status', 'closed')->exists();
    }
}
