<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use HasFactory, SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'phone',
        'balance',
        'is_active',
    ];

    protected $casts = [
        'id' => 'string',
        'balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * الحركات المالية الخاصة بهذا العامل
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'worker_id', 'id');
    }
}
