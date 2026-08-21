<?php

namespace Database\Factories;

use App\Enums\PriceSource;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stock_id' => Stock::factory(),
            'harga' => $this->faker->randomFloat(2, 1000, 5000),
            'sumber' => PriceSource::MANUAL->value,
            'is_locked_manual' => false,
            'diperbarui_pada' => now(),
        ];
    }
}