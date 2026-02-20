<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditScore extends Model
{
    protected $fillable = [
    'user_id',
    'score',
    'status',
    'last_updated_at',
    ];
}
