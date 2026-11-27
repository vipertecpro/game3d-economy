<?php

namespace Vipertecpro\Game3dEconomy;

use Vipertecpro\Game3d\Kit;

/** The economy add-on's kit: its events, for a screen's on<Kit><Event>() methods and sounds. */
final class EconomyKit implements Kit
{
    public function name(): string
    {
        return 'economy';
    }

    public function register(): void {}

    public function events(): array
    {
        return [
            'purchased' => 'a purchase completed and its grants were given (`product`)',
            'rewarded' => 'a rewarded ad was watched to the end (`placement`)',
        ];
    }

    public function handle(string $event, array $data): void {}
}
