<?php

namespace Vipertecpro\Game3dEconomy;

final readonly class AdResult
{
    public function __construct(public PurchaseStatus $status, public string $placement, public ?StoreSheet $sheet = null) {}
}
