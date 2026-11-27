<?php

namespace Vipertecpro\Game3dEconomy;

/** A rewarded ad that is a sheet labelled "Simulated ad": the reward flow, with no ad network. */
final class SimulatedAds implements AdProvider
{
    public const LABEL = 'Simulated ad';

    /** @var array<string, string> */
    private array $open = [];

    public function showRewarded(string $placement): AdResult
    {
        $token = bin2hex(random_bytes(8));
        $this->open[$token] = $placement;

        return new AdResult(PurchaseStatus::Pending, $placement, new StoreSheet($token, self::LABEL, 'Watch for a reward', $placement, ''));
    }

    /** Watched to the end: the reward is earned. */
    public function finish(string $token): AdResult
    {
        $placement = $this->open[$token] ?? null;
        unset($this->open[$token]);

        return new AdResult($placement === null ? PurchaseStatus::Failed : PurchaseStatus::Completed, (string) $placement);
    }

    public function skip(string $token): AdResult
    {
        $placement = (string) ($this->open[$token] ?? '');
        unset($this->open[$token]);

        return new AdResult(PurchaseStatus::Cancelled, $placement);
    }

    public function isSimulated(): bool
    {
        return true;
    }
}
