<?php

namespace Vipertecpro\Game3dEconomy;


/**
 * The game's economy: a wallet, lives, entitlements, a store and rewarded
 * ads, kept in the `economy` save slot. A completed purchase is handed to
 * `complete()`, which gives what its product grants (coins, a flag bought);
 * `refund()` takes back only what was bought.
 */
final class Economy
{
    private Wallet $wallet;

    private Lives $lives;

    private Entitlements $entitlements;

    /** @var (callable(string, array<string, mixed>): void)|null  how a kit event is sent (the scene's emit by default) */
    private $emit;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly Catalog $catalog,
        private readonly Store $store,
        private readonly AdProvider $ads,
        ?callable $emit = null,
    ) {
        $this->wallet = new Wallet($ledger);
        $this->lives = new Lives($ledger);
        $this->entitlements = new Entitlements($ledger);
        $this->emit = $emit;
    }

    public function wallet(): Wallet
    {
        return $this->wallet;
    }

    public function lives(): Lives
    {
        return $this->lives;
    }

    public function entitlements(): Entitlements
    {
        return $this->entitlements;
    }

    public function store(): Store
    {
        return $this->store;
    }

    public function ads(): AdProvider
    {
        return $this->ads;
    }

    public function catalog(): Catalog
    {
        return $this->catalog;
    }

    /** True when the saved economy was damaged past recovery and started empty: offer a restore. */
    public function wasLost(): bool
    {
        return (bool) ($this->ledger->state['recovered'] ?? false);
    }

    /** Give what a completed purchase's product grants; anything not completed gives nothing. */
    public function complete(PurchaseResult $result): bool
    {
        $p = $this->catalog->get($result->productId);
        if ($result->status !== PurchaseStatus::Completed || $p === null) {
            return false;
        }
        foreach ((array) ($p['coins'] ?? []) as $currency => $amount) {
            $this->wallet->add((string) $currency, (int) $amount);
        }
        if (is_string($p['grants'] ?? null)) {
            $this->entitlements->grant($p['grants'], GrantSource::Bought);
        }
        $this->send('purchased', ['product' => $result->productId]);

        return true;
    }

    /** The store says a purchase was refunded: what it gave as bought goes. */
    public function refund(string $productId): void
    {
        $p = $this->catalog->get($productId);
        if (is_string($p['grants'] ?? null)) {
            $this->entitlements->revoke($p['grants'], GrantSource::Bought);
        }
    }

    /** What the store says this player owns, granted again (a new phone, a lost save). */
    public function restore(): array
    {
        $restored = $this->store->restore();
        foreach ($restored as $id) {
            $p = $this->catalog->get($id);
            if (is_string($p['grants'] ?? null)) {
                $this->entitlements->grant($p['grants'], GrantSource::Bought);
            }
        }

        return $restored;
    }

    /**
     * A rewarded ad watched to the end gives `$coins`: true when it did.
     *
     * @param  array<string, int>  $coins
     */
    public function reward(AdResult $result, array $coins = []): bool
    {
        if ($result->status !== PurchaseStatus::Completed) {
            return false;
        }
        foreach ($coins as $currency => $amount) {
            $this->wallet->add((string) $currency, (int) $amount);
        }
        $this->send('rewarded', ['placement' => $result->placement]);

        return true;
    }

    /** @param  array<string, mixed>  $data */
    private function send(string $event, array $data): void
    {
        if ($this->emit !== null) {
            ($this->emit)($event, $data);
        }
    }
}
