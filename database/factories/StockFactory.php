<?php

namespace Database\Factories;

use App\Enums\StockCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticker' => strtoupper($this->faker->unique()->lexify('????')),
            'nama' => $this->faker->company(),
            'kategori' => StockCategory::SAHAM->value,
            'sektor' => $this->faker->randomElement(['Perbankan', 'Konsumer', 'Energi']),
            'is_custom' => false,
        ];
    }
}