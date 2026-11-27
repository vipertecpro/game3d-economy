<?php

namespace Vipertecpro\Game3dEconomy;

/**
 * The demo's store: no money, ever. A purchase opens a {@see StoreSheet}
 * labelled "Demo store, no money is charged"; the app shows it and calls
 * `confirm()` or `cancel()`. What it "sold" is remembered (restore works,
 * subscriptions run their days), and `game3d:doctor --release` warns while
 * it is the store.
 */
final class FakeStore implements Store
{
    public const LABEL = 'Demo store, no money is charged';

    public function __construct(private readonly Catalog $catalog, private readonly Ledger $ledger) {}

    public function products(array $ids): array
    {
        $products = [];
        foreach ($ids as $id) {
            $p = $this->catalog->get($id);
            if ($p !== null) {
                $products[] = new Product($id, (string) ($p['title'] ?? $id), $p['type'], 'Demo · free');
            }
        }

        return $products;
    }

    public function purchase(string $id): PurchaseResult
    {
        $p = $this->catalog->get($id);
        if ($p === null) {
            return new PurchaseResult(PurchaseStatus::Failed, $id, error: "no product '{$id}'");
        }
        $token = bin2hex(random_bytes(8));
        $this->ledger->open('store', $token, $id);

        return new PurchaseResult(PurchaseStatus::Pending, $id, new StoreSheet($token, self::LABEL, (string) ($p['title'] ?? $id), $id, 'Demo · free'));
    }

    /** The player said yes on the sheet: Completed (once per sheet). */
    public function confirm(string $token): PurchaseResult
    {
        $id = $this->ledger->close('store', $token);
        if ($id === null) {
            return new PurchaseResult(PurchaseStatus::Failed, '', error: 'no such sheet open');
        }
        $p = $this->catalog->get($id);
        if (($p['type'] ?? null) !== 'consumable') {
            $this->ledger->state['owned'][$id] = $p['type'] === 'subscription'
                ? (int) $this->ledger->now() + 86400 * max(1, (int) ($p['days'] ?? 30))
                : true;
            $this->ledger->persist();
        }

        return new PurchaseResult(PurchaseStatus::Completed, $id, transactionId: 'demo-'.$token);
    }

    public function cancel(string $token): PurchaseResult
    {
        return new PurchaseResult(PurchaseStatus::Cancelled, (string) $this->ledger->close('store', $token));
    }

    /** A demo refund: the product is no longer owned, so restore() leaves it out. */
    public function forget(string $id): void
    {
        unset($this->ledger->state['owned'][$id]);
        $this->ledger->persist();
    }

    public function restore(): array
    {
        $owned = [];
        foreach ($this->ledger->state['owned'] ?? [] as $id => $until) {
            if ($until === true || $this->subscription($id)->active) {
                $owned[] = (string) $id;
            }
        }

        return $owned;
    }

    public function subscription(string $id): SubscriptionStatus
    {
        $until = $this->ledger->state['owned'][$id] ?? null;
        if (! is_int($until)) {
            return new SubscriptionStatus(false);
        }

        return new SubscriptionStatus($until > $this->ledger->now(), $until);
    }

    public function isDemo(): bool
    {
        return true;
    }
}
