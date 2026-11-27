<?php

namespace Vipertecpro\Game3dEconomy;

/** A rewarded ad that is a sheet labelled "Simulated ad": the reward flow, with no ad network. */
final class SimulatedAds implements AdProvider
{
    public const LABEL = 'Simulated ad';

    public function __construct(private readonly Ledger $ledger) {}

    public function showRewarded(string $placement): AdResult
    {
        $token = bin2hex(random_bytes(8));
        $this->ledger->open('ad', $token, $placement);

        return new AdResult(PurchaseStatus::Pending, $placement, new StoreSheet($token, self::LABEL, 'Watch for a reward', $placement, ''));
    }

    /** Watched to the end: the reward is earned. */
    public function finish(string $token): AdResult
    {
        $placement = $this->ledger->close('ad', $token);

        return new AdResult($placement === null ? PurchaseStatus::Failed : PurchaseStatus::Completed, (string) $placement);
    }

    public function skip(string $token): AdResult
    {
        return new AdResult(PurchaseStatus::Cancelled, (string) $this->ledger->close('ad', $token));
    }

    public function isSimulated(): bool
    {
        return true;
    }
}
