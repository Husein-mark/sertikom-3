<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'value',
        'min_purchase',
        'max_discount',
        'is_automatic',
        'is_active',
        'start_date',
        'end_date',
        'usage_limit',
        'used_count',
        'description',
    ];

    protected $casts = [
        'value' => 'integer',
        'min_purchase' => 'integer',
        'max_discount' => 'integer',
        'is_automatic' => 'boolean',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Scope query untuk diskon/voucher yang masih aktif dan berlaku
     */
    public function scopeActive(Builder $query): Builder
    {
        $today = Carbon::today();

        return $query->where('is_active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            })
            ->where(function ($q) {
                $q->whereNull('usage_limit')->orWhereRaw('used_count < usage_limit');
            });
    }

    /**
     * Scope query untuk diskon otomatis
     */
    public function scopeAutomatic(Builder $query): Builder
    {
        return $query->active()->where('is_automatic', true);
    }

    /**
     * Cek apakah voucher/diskon valid untuk subtotal tertentu
     */
    public function isValidForAmount(int $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = Carbon::today();
        if ($this->start_date && $today->lt($this->start_date)) {
            return false;
        }

        if ($this->end_date && $today->gt($this->end_date)) {
            return false;
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        if ($subtotal < $this->min_purchase) {
            return false;
        }

        return true;
    }

    /**
     * Hitung besaran diskon berdasarkan subtotal belanja
     */
    public function calculateDiscount(int $subtotal): int
    {
        if (! $this->isValidForAmount($subtotal)) {
            return 0;
        }

        $discount = 0;
        if ($this->type === 'percentage') {
            $discount = (int) round(($subtotal * $this->value) / 100);
            if ($this->max_discount !== null && $discount > $this->max_discount) {
                $discount = $this->max_discount;
            }
        } else {
            $discount = $this->value;
        }

        // Diskon tidak boleh melebihi subtotal
        return min($discount, $subtotal);
    }

    /**
     * Format label besaran diskon
     */
    public function getDiscountLabel(): string
    {
        if ($this->type === 'percentage') {
            return $this->value.'%';
        }

        return 'IDR '.number_format($this->value, 0, ',', '.');
    }
}
