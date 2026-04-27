<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory, SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'type',
        'balance',
        'is_active',
    ];

    protected $casts = [
        'id' => 'string',
        'balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * الحركات المالية المرتبطة بهذا الحساب (الخزينة/البنك)
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'account_id', 'id');
    }
}
