<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanInstallment extends Model
{
    protected $table = 'loan_installments';

    protected $fillable = [
        'loan_id',
        'installment_number',
        'due_date',
        'principal_amount',
        'interest_amount',
        'total_amount',
        'paid_principal',
        'paid_interest',
        'penalty_amount',
        'status',
        'paid_at',
    ];

    
    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}