<?php

namespace Database\Factories;

use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;

class DiscountFactory extends Factory
{
    protected $model = Discount::class;

    public function definition(): array
    {
        return [
            'name' => 'Voucher Promo '.fake()->word(),
            'code' => strtoupper(fake()->unique()->lexify('PROMO???')),
            'type' => 'fixed',
            'value' => 10000,
            'min_purchase' => 60000,
            'max_discount' => null,
            'is_automatic' => false,
            'is_active' => true,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'usage_limit' => 100,
            'used_count' => 0,
            'description' => 'Promo diskon belanja minimal 60rb',
        ];
    }

    public function automatic(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Diskon Otomatis Belanja > 60rb',
            'code' => null,
            'is_automatic' => true,
            'min_purchase' => 60000,
            'value' => 5000,
        ]);
    }

    public function percentage(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'percentage',
            'value' => 10,
            'min_purchase' => 60000,
            'max_discount' => 20000,
        ]);
    }
}
