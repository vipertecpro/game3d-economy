<?php

namespace Vipertecpro\Game3dEconomy;


/**
 * The game's economy: a wallet, lives, entitlements, a store and rewarded
 * ads, kept in the `economy` save slot. A completed purchase is handed to
 * `complete()`, which gives what its product grants (coins, a flag bought,
 * a subscription's flag until it ends), once per transaction; `refund()`
 * takes back only what was bought. Its `purchased` and `rewarded` events go
 * to whatever `onEvent()` is given (a scene's emit, say); none by default.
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

    /** @param  callable(string, array<string, mixed>): void  $emit  where its events go */
    public function onEvent(callable $emit): self
    {
        $this->emit = $emit;

        return $this;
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
        // Once per transaction: a purchase handed in again (a retried callback) grants nothing more.
        $done = (array) ($this->ledger->state['transactions'] ?? []);
        if ($result->transactionId !== null) {
            if (in_array($result->transactionId, $done, true)) {
                return false;
            }
            $this->ledger->state['transactions'] = array_slice([...$done, $result->transactionId], -256);
        }
        foreach ((array) ($p['coins'] ?? []) as $currency => $amount) {
            $this->wallet->add((string) $currency, (int) $amount);
        }
        if (is_string($p['grants'] ?? null)) {
            $this->entitlements->grant($p['grants'], GrantSource::Bought, $this->until($result->productId, $p));
        }
        $this->ledger->persist();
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
        if ($this->store instanceof FakeStore) {
            $this->store->forget($productId);
        }
    }

    /**
     * When a bought flag ends: a subscription's at the end the store gives,
     * anything else never.
     *
     * @param  array<string, mixed>  $p
     */
    private function until(string $productId, array $p): ?int
    {
        if (($p['type'] ?? null) !== 'subscription') {
            return null;
        }

        return $this->store->subscription($productId)->expiresAt ?? (int) $this->ledger->now();
    }

    /** What the store says this player owns, granted again (a new phone, a lost save). */
    public function restore(): array
    {
        $restored = $this->store->restore();
        foreach ($restored as $id) {
            $p = $this->catalog->get($id);
            if (is_string($p['grants'] ?? null)) {
                $this->entitlements->grant($p['grants'], GrantSource::Bought, $this->until($id, $p));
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
