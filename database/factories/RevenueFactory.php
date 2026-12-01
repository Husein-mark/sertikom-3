<?php

namespace Database\Factories;

use App\Models\Revenue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RevenueFactory extends Factory
{
    protected $model = Revenue::class;

    public function definition(): array
    {
        return [
            'source' => 'sewa_booth',
            'title' => 'Pendapatan Sewa Tenant '.fake()->words(2, true),
            'amount' => fake()->numberBetween(100000, 2000000),
            'transaction_date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'user_id' => User::factory(),
            'notes' => fake()->sentence(),
            'attachment' => null,
        ];
    }
}
