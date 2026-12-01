<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('subtotal')->nullable()->after('unit_price');
            $table->integer('discount_amount')->default(0)->after('subtotal');
            $table->string('voucher_code')->nullable()->after('discount_amount');
            $table->foreignId('discount_id')->nullable()->after('voucher_code')->constrained('discounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['discount_id']);
            $table->dropColumn(['subtotal', 'discount_amount', 'voucher_code', 'discount_id']);
        });
    }
};
