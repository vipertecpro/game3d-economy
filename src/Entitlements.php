<?php

namespace Vipertecpro\Game3dEconomy;

/**
 * Things the player owns (a character, "no ads"): one flag, given by
 * earning it or by buying it. It is owned while either holds, so a refund
 * of a character also earned at level 10 leaves it owned.
 */
final class Entitlements
{
    public function __construct(private readonly Ledger $ledger) {}

    /** Give `$flag` by `$source`, for good or (a subscription) `$until` a Unix time. */
    public function grant(string $flag, GrantSource $source, ?int $until = null): void
    {
        $this->ledger->state['entitlements'][$flag][$source->value] = $until ?? true;
        $this->ledger->persist();
    }

    public function revoke(string $flag, GrantSource $source): void
    {
        unset($this->ledger->state['entitlements'][$flag][$source->value]);
        if (($this->ledger->state['entitlements'][$flag] ?? []) === []) {
            unset($this->ledger->state['entitlements'][$flag]);
        }
        $this->ledger->persist();
    }

    /** Owned now: by any source still holding (a subscription's until its end). */
    public function has(string $flag): bool
    {
        return $this->sources($flag) !== [];
    }

    /** @return list<GrantSource> the sources holding now */
    public function sources(string $flag): array
    {
        $holding = [];
        foreach ((array) ($this->ledger->state['entitlements'][$flag] ?? []) as $source => $until) {
            $known = GrantSource::tryFrom((string) $source);
            if ($known !== null && ($until === true || (is_int($until) && $until > $this->ledger->now()))) {
                $holding[] = $known;
            }
        }

        return $holding;
    }
}
