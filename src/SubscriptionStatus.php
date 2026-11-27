<?php

namespace Vipertecpro\Game3dEconomy;

final readonly class SubscriptionStatus
{
    public function __construct(public bool $active, public ?int $expiresAt = null) {}
}
