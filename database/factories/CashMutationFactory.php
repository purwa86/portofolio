<?php

namespace Database\Factories;

use App\Enums\CashMutationType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CashMutationFactory extends Factory
{
    public function definition(): array
    {
        $jumlah = $this->faker->randomFloat(2, 100000, 5000000);

        return [
            'user_id' => User::factory(),
            'tanggal' => $this->faker->date(),
            'tipe' => CashMutationType::DEPOSIT->value,
            'jumlah' => $jumlah,
            'saldo_kumulatif' => $jumlah,
            'keterangan' => null,
        ];
    }

    /**
     * State: mutasi penarikan.
     */
    public function withdraw(): static
    {
        return $this->state(fn () => [
            'tipe' => CashMutationType::WITHDRAW->value,
        ]);
    }
}