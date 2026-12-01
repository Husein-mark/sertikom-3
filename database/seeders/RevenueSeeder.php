<?php

namespace Database\Seeders;

use App\Models\Revenue;
use App\Models\User;
use Illuminate\Database\Seeder;

class RevenueSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $adminId = $admin?->id;

        $records = [
            [
                'source' => 'sewa_booth',
                'title' => 'Sewa Booth Tenant Kuliner Foodcourt',
                'amount' => 3500000,
                'transaction_date' => now()->subDays(12)->format('Y-m-d'),
                'user_id' => $adminId,
                'notes' => 'Pembayaran sewa bulan berjalan tenant Es Cendol & Snack Rumpin.',
            ],
            [
                'source' => 'parkir',
                'title' => 'Setoran Retribusi Parkir Bus & Mobil',
                'amount' => 1250000,
                'transaction_date' => now()->subDays(6)->format('Y-m-d'),
                'user_id' => $adminId,
                'notes' => 'Pemasukan parkir rombongan pengunjung akhir pekan.',
            ],
            [
                'source' => 'merchandise',
                'title' => 'Penjualan Merchandise & Souvenir Park',
                'amount' => 850000,
                'transaction_date' => now()->subDays(3)->format('Y-m-d'),
                'user_id' => $adminId,
                'notes' => 'Penjualan kaos, topi, dan boneka maskot satwa.',
            ],
            [
                'source' => 'sponsorship',
                'title' => 'Sponsorship Branding Banner Pintu Masuk',
                'amount' => 2000000,
                'transaction_date' => now()->subDays(1)->format('Y-m-d'),
                'user_id' => $adminId,
                'notes' => 'Kerjasama penempatan media promosi minuman teh kemasan.',
            ],
        ];

        foreach ($records as $record) {
            Revenue::create($record);
        }
    }
}
