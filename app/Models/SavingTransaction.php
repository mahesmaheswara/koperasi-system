<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class SavingTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'savings_id',
        'user_id',
        'type',
        'amount',
        'description',
        'created_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted()
    {
        static::creating(function ($transaction) {
            if (empty($transaction->user_id) && $transaction->savings) {
                $transaction->user_id = $transaction->savings->user_id;
            }
        });
    }

    public function savings()
    {
        return $this->belongsTo(Savings::class, 'savings_id', 'id');
    }
}
