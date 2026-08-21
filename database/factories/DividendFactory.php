<?php

namespace Database\Factories;

use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DividendFactory extends Factory
{
    public function definition(): array
    {
        $dps = $this->faker->randomFloat(2, 10, 200);
        $lot = $this->faker->randomFloat(4, 1, 20);

        return [
            'user_id' => User::factory(),
            'stock_id' => Stock::factory(),
            'tanggal' => $this->faker->date(),
            'dps' => $dps,
            'lot' => $lot,
            'total_diterima' => bcmul((string) $dps, (string) $lot, 2),
            'keterangan' => null,
        ];
    }
}