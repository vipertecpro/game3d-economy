<?php

namespace Vipertecpro\Game3dEconomy;

/**
 * A store: the demo's FakeStore, or a real one (an adapter over a billing
 * plugin). Prices come from the store, never from the game.
 */
interface Store
{
    /**
     * @param  list<string>  $ids
     * @return list<Product>
     */
    public function products(array $ids): array;

    /** Start buying `$id`: Completed at once, or Pending until the player or the store finishes it. */
    public function purchase(string $id): PurchaseResult;

    /** @return list<string> the entitlements and subscriptions this player owns, for a new phone */
    public function restore(): array;

    public function subscription(string $id): SubscriptionStatus;

    /** True for a store that charges nothing: `game3d:doctor --release` warns while one is active. */
    public function isDemo(): bool;
}
