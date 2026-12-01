<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable()->unique();
            $table->enum('type', ['fixed', 'percentage'])->default('fixed');
            $table->integer('value'); // Nominal rupiah jika fixed, persen (1-100) jika percentage
            $table->integer('min_purchase')->default(0); // Contoh: 60000 untuk aturan pembelian > 60rb
            $table->integer('max_discount')->nullable(); // Maksimal diskon dalam rupiah jika tipe persentase
            $table->boolean('is_automatic')->default(false); // Diskon otomatis tanpa perlu kode
            $table->boolean('is_active')->default(true);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
