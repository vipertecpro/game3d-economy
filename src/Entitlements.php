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

    public function grant(string $flag, GrantSource $source): void
    {
        $sources = $this->ledger->state['entitlements'][$flag] ?? [];
        if (! in_array($source->value, $sources, true)) {
            $sources[] = $source->value;
            $this->ledger->state['entitlements'][$flag] = $sources;
            $this->ledger->persist();
        }
    }

    public function revoke(string $flag, GrantSource $source): void
    {
        $sources = array_values(array_diff($this->ledger->state['entitlements'][$flag] ?? [], [$source->value]));
        if ($sources === []) {
            unset($this->ledger->state['entitlements'][$flag]);
        } else {
            $this->ledger->state['entitlements'][$flag] = $sources;
        }
        $this->ledger->persist();
    }

    public function has(string $flag): bool
    {
        return ($this->ledger->state['entitlements'][$flag] ?? []) !== [];
    }

    /** @return list<GrantSource> */
    public function sources(string $flag): array
    {
        return array_map(fn (string $s): GrantSource => GrantSource::from($s), $this->ledger->state['entitlements'][$flag] ?? []);
    }
}
