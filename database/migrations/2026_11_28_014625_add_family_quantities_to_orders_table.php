<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('adult_qty')->nullable()->default(0)->after('quantity');
            $table->integer('child_qty')->nullable()->default(0)->after('adult_qty');
            $table->integer('elderly_qty')->nullable()->default(0)->after('child_qty');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['adult_qty', 'child_qty', 'elderly_qty']);
        });
    }
};
