<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'account_id',
        'worker_id',
        'expense_category_id',
        'type', // loan, gold_purchase, expense, settlement
        'total_amount',
        'paid_amount',
        'worker_balance_after',
        'account_balance_after',
        'notes',
    ];

    protected $casts = [
        'id' => 'string',
        'account_id' => 'string',
        'worker_id' => 'string',
        'expense_category_id' => 'string',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'worker_balance_after' => 'decimal:2',
        'account_balance_after' => 'decimal:2',
    ];

    /**
     * الحساب المرتبط (الخزينة/البنك)
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'id');
    }

    /**
     * العامل المرتبط (إن وجد)
     */
    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'worker_id', 'id');
    }

    /**
     * تصنيف المصروفات المرتبط (إن وجد)
     */
    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id', 'id');
    }
}
