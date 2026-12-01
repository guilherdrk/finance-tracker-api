<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\BillingType;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringBill extends Model
{

    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'billing_type',
        'default_amount_cents',
        'due_day',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_amount_cents' => 'integer',
            'due_day' => 'integer',
            'is_active' => 'boolean',
            'billing_type' => BillingType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
