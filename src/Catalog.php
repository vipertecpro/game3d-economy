<?php

namespace Vipertecpro\Game3dEconomy;

use InvalidArgumentException;

/**
 * What each product is and gives: `['coins_500' => ['type' => 'consumable',
 * 'title' => '500 coins', 'coins' => ['coins' => 500]], 'hero_ninja' =>
 * ['type' => 'entitlement', 'title' => 'Ninja', 'grants' => 'hero.ninja'],
 * 'vip' => ['type' => 'subscription', 'title' => 'VIP', 'grants' => 'vip',
 * 'days' => 30]]`.
 */
final class Catalog
{
    /** @param  array<string, array<string, mixed>>  $products */
    public function __construct(private readonly array $products)
    {
        foreach ($products as $id => $p) {
            if (! in_array($p['type'] ?? null, ['consumable', 'entitlement', 'subscription'], true)) {
                throw new InvalidArgumentException("game3d-economy: product '{$id}' needs a type: consumable, entitlement or subscription");
            }
        }
    }

    /** @return array<string, mixed>|null */
    public function get(string $id): ?array
    {
        return $this->products[$id] ?? null;
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->products);
    }
}
