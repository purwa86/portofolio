<?php

namespace Database\Factories;

use App\Enums\TransactionAction;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        $lot = $this->faker->randomFloat(4, 1, 10);
        $harga = $this->faker->randomFloat(2, 1000, 5000);
        $fee = 0;

        return [
            'user_id' => User::factory(),
            'stock_id' => Stock::factory(),
            'tanggal' => $this->faker->date(),
            'aksi' => TransactionAction::BUY->value,
            'lot' => $lot,
            'harga' => $harga,
            'fee' => $fee,
            'total_termasuk_fee' => bcadd(bcmul((string) $lot, (string) $harga, 2), (string) $fee, 2),
            'keterangan' => null,
        ];
    }

    /**
     * State: transaksi jual.
     */
    public function sell(): static
    {
        return $this->state(fn () => [
            'aksi' => TransactionAction::SELL->value,
        ]);
    }
}