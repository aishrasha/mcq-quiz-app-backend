<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_type',
        'platform',
        'transaction_id',
        'product_id',
        'purchase_date',
        'expiry_date',
        'is_active',
        'auto_renew',
        'receipt_data',
    ];

    protected $casts = [
        'purchase_date' => 'datetime',
        'expiry_date' => 'datetime',
        'is_active' => 'boolean',
        'auto_renew' => 'boolean',
        'receipt_data' => 'array',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                    ->where('expiry_date', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<=', now());
    }

    // Helper methods
    public function isExpired(): bool
    {
        return $this->expiry_date <= now();
    }

    public function isValid(): bool
    {
        return $this->is_active && !$this->isExpired();
    }

    public function daysRemaining(): int
    {
        if ($this->isExpired()) {
            return 0;
        }
        return now()->diffInDays($this->expiry_date);
    }

    public function covers($category): bool
    {
        return $this->plan_type === 'both' || $this->plan_type === $category;
    }
}
