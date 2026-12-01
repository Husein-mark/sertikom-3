<?php

namespace Database\Seeders;

use App\Models\Discount;
use Illuminate\Database\Seeder;

class DiscountSeeder extends Seeder
{
    public function run(): void
    {
        Discount::updateOrCreate(
            ['code' => 'HEMAT60'],
            [
                'name' => 'Voucher Hemat 10Rb (Min. 60Rb)',
                'type' => 'fixed',
                'value' => 10000,
                'min_purchase' => 60000,
                'max_discount' => null,
                'is_automatic' => false,
                'is_active' => true,
                'start_date' => now()->subDay(),
                'end_date' => now()->addMonths(6),
                'usage_limit' => 500,
                'used_count' => 0,
                'description' => 'Potongan langsung Rp 10.000 untuk transaksi tiket minimal Rp 60.000.',
            ]
        );

        Discount::updateOrCreate(
            ['code' => 'DISKON10'],
            [
                'name' => 'Voucher Diskon 10% (Min. 60Rb)',
                'type' => 'percentage',
                'value' => 10,
                'min_purchase' => 60000,
                'max_discount' => 25000,
                'is_automatic' => false,
                'is_active' => true,
                'start_date' => now()->subDay(),
                'end_date' => now()->addMonths(6),
                'usage_limit' => 300,
                'used_count' => 0,
                'description' => 'Diskon 10% hingga Rp 25.000 dengan pembelian tiket minimal Rp 60.000.',
            ]
        );

        Discount::updateOrCreate(
            ['name' => 'Diskon Otomatis Belanja > 60Rb'],
            [
                'code' => null,
                'type' => 'fixed',
                'value' => 5000,
                'min_purchase' => 60000,
                'max_discount' => null,
                'is_automatic' => false, // Default false agar user bisa aktifkan via toggle di admin panel atau gunakan voucher
                'is_active' => true,
                'start_date' => now()->subDay(),
                'end_date' => now()->addMonths(6),
                'usage_limit' => null,
                'used_count' => 0,
                'description' => 'Diskon otomatis Rp 5.000 langsung terpotong saat pembelian mencapai minimal Rp 60.000.',
            ]
        );
    }
}
