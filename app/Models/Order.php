<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'user_id',
        'type',
        'ticket_id',
        'package_id',
        'visit_date',
        'quantity',
        'adult_qty',
        'child_qty',
        'elderly_qty',
        'unit_price',
        'subtotal',
        'discount_amount',
        'voucher_code',
        'discount_id',
        'total_price',
        'status',
        'customer_name',
        'customer_email',
        'customer_phone',
        'school_name',
        'school_address',
        'pic_name',
        'pic_position',
        'pic_phone',
        'pic_email',
        'notes',
        'admin_notes',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'quantity' => 'integer',
        'unit_price' => 'integer',
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'total_price' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function revenue(): HasOne
    {
        return $this->hasOne(Revenue::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function eTicket(): HasOne
    {
        return $this->hasOne(ETicket::class);
    }

    public function isGeneral(): bool
    {
        return $this->type === 'general';
    }

    public function isSchool(): bool
    {
        return $this->type === 'school';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function hasDiscount(): bool
    {
        return ($this->discount_amount ?? 0) > 0;
    }

    public function getSubtotal(): int
    {
        if ($this->subtotal !== null && $this->subtotal > 0) {
            return $this->subtotal;
        }

        return $this->total_price + ($this->discount_amount ?? 0);
    }

    public function isFamily(): bool
    {
        return ($this->ticket && $this->ticket->isFamily()) || ($this->adult_qty > 0 || $this->child_qty > 0 || $this->elderly_qty > 0);
    }

    public function getFamilyBreakdown(): string
    {
        $parts = [];
        if ($this->adult_qty > 0) {
            $parts[] = $this->adult_qty.' Dewasa';
        }
        if ($this->child_qty > 0) {
            $parts[] = $this->child_qty.' Anak';
        }
        if ($this->elderly_qty > 0) {
            $parts[] = $this->elderly_qty.' Lansia';
        }

        return ! empty($parts) ? implode(', ', $parts) : ($this->notes ?: ($this->quantity.' Orang'));
    }
}
