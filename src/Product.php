<?php

namespace Vipertecpro\Game3dEconomy;

/** Something the store sells: `consumable` (coins), `entitlement` (bought once) or `subscription`. */
final readonly class Product
{
    public function __construct(
        public string $id,
        public string $title,
        public string $type,
        public string $price,
    ) {}
}
