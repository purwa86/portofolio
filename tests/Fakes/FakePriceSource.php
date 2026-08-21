<?php

namespace Tests\Fakes;

use App\Contracts\PriceSourceInterface;

class FakePriceSource implements PriceSourceInterface
{
    /**
     * @param array<string, string> $prices
     */
    public function __construct(private array $prices = [])
    {
    }

    public function getPrice(string $ticker): ?string
    {
        return $this->prices[$ticker] ?? null;
    }

    public function getAllPrices(): array
    {
        return $this->prices;
    }
}