<?php

namespace Vipertecpro\Game3dEconomy;

use InvalidArgumentException;

/** Currencies and consumables, whole numbers that never go below 0. */
final class Wallet
{
    public function __construct(private readonly Ledger $ledger) {}

    public function balance(string $currency = 'coins'): int
    {
        return (int) ($this->ledger->state['wallet'][$currency] ?? 0);
    }

    public function has(string $currency, int $amount): bool
    {
        return $this->balance($currency) >= $amount;
    }

    public function add(string $currency, int $amount): int
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('game3d-economy: add a positive amount; spend() takes some away');
        }
        $this->ledger->state['wallet'][$currency] = min(PHP_INT_MAX - 1, $this->balance($currency) + $amount);
        $this->ledger->persist();

        return $this->balance($currency);
    }

    /** Take `$amount` if there is that much (true), else nothing (false). */
    public function spend(string $currency, int $amount): bool
    {
        if ($amount < 0 || ! $this->has($currency, $amount)) {
            return false;
        }
        $this->ledger->state['wallet'][$currency] = $this->balance($currency) - $amount;
        $this->ledger->persist();

        return true;
    }
}
