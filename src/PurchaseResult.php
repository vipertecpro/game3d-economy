<?php

namespace Vipertecpro\Game3dEconomy;

final readonly class PurchaseResult
{
    public function __construct(
        public PurchaseStatus $status,
        public string $productId,
        public ?StoreSheet $sheet = null,
        public ?string $error = null,
        public ?string $transactionId = null,
    ) {}
}
