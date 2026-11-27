<?php

namespace Vipertecpro\Game3dEconomy;

/**
 * What a demo store (or a simulated ad) asks the app to show: a sheet with
 * its `label` in plain view, the product, and two buttons that call
 * `confirm($token)` or `cancel($token)`. The label is fixed: a demo never
 * looks like a real store.
 */
final readonly class StoreSheet
{
    public function __construct(
        public string $token,
        public string $label,
        public string $title,
        public string $productId,
        public string $price,
    ) {}
}
