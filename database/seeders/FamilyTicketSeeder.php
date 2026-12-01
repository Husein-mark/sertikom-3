<?php

namespace Database\Seeders;

use App\Models\Ticket;
use Illuminate\Database\Seeder;

class FamilyTicketSeeder extends Seeder
{
    public function run(): void
    {
        Ticket::firstOrCreate(
            ['name' => 'Tiket Paket Keluarga'],
            [
                'price' => 55000,
                'min_age' => null,
                'max_age' => null,
                'description' => 'Paket fleksibel 1 transaksi untuk rombongan keluarga. Anda dapat mengatur jumlah dewasa, anak-anak, dan lansia secara bebas dalam satu formulir.',
                'features' => "Akses Seluruh Anggota Keluarga dalam 1 E-Ticket\nBebas Atur Komposisi Dewasa, Anak & Lansia\nPerhitungan Tarif Otomatis Sesuai Kategori\nAkses Seluruh Area Rekreasi & Mini Zoo\nJalur Masuk Bersama Tanpa Pisah Transaksi",
                'is_active' => true,
            ]
        );
    }
}
