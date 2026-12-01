<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Revenue extends Model
{
    use HasFactory;

    protected $fillable = [
        'source',
        'title',
        'amount',
        'transaction_date',
        'order_id',
        'user_id',
        'notes',
        'attachment',
    ];

    protected $casts = [
        'amount' => 'integer',
        'transaction_date' => 'date',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function getSources(): array
    {
        return [
            'tiket' => 'Penjualan Tiket & Paket Wisata',
            'sewa_booth' => 'Sewa Booth & Tenant Kuliner',
            'parkir' => 'Retribusi Parkir Kendaraan',
            'merchandise' => 'Penjualan Merchandise & Souvenir',
            'sponsorship' => 'Sponsorship & Kerjasama Event',
            'lainnya' => 'Pendapatan Lain-lain',
        ];
    }

    public function getSourceLabel(): string
    {
        $sources = self::getSources();

        return $sources[$this->source] ?? ucfirst(str_replace('_', ' ', $this->source));
    }
}
