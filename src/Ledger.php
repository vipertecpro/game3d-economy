<?php

namespace Vipertecpro\Game3dEconomy;

use Closure;
use Vipertecpro\Game3dSave\SaveManager;
use Vipertecpro\Game3dSave\SaveStatus;

/**
 * The economy's state, kept in its own save slot (`economy`), apart from
 * the game's: starting a new game never takes back what was bought. Read
 * once, written after every change.
 */
final class Ledger
{
    public const SLOT = 'economy';

    /** @var array<string, mixed> */
    public array $state;

    public readonly Closure $clock;

    public function __construct(private readonly SaveManager $saves, ?Closure $clock = null)
    {
        $this->clock = $clock ?? static fn (): float => microtime(true);
        $loaded = $saves->slot(self::SLOT)->load();
        $this->state = $loaded->usable() ? $loaded->data : [];
        // Damaged past recovery (empty now) or read from the backup (perhaps
        // one change behind, a purchase missing): said so, and a store's
        // restore() gets purchases back.
        $this->state['recovered'] = in_array($loaded->status, [SaveStatus::Corrupt, SaveStatus::Recovered], true);
        // Saved by a newer version of the game: read, never written over.
        $this->readOnly = $loaded->status === SaveStatus::Newer;
    }

    public readonly bool $readOnly;

    public function now(): float
    {
        return ($this->clock)();
    }

    public function persist(): void
    {
        if (! $this->readOnly) {
            $this->saves->slot(self::SLOT)->write(array_diff_key($this->state, ['recovered' => true]));
        }
    }

    /** A sheet the player has open (a purchase, an ad), kept with the state: it is finished in a later request. */
    public function open(string $kind, string $token, string $what): void
    {
        $this->state['open'][$kind][$token] = $what;
        // Only the latest few: sheets abandoned on a closed app do not pile up.
        $this->state['open'][$kind] = array_slice($this->state['open'][$kind], -16, null, true);
        $this->persist();
    }

    /** The sheet's product or placement, taken off the open list; null if it is not open. */
    public function close(string $kind, string $token): ?string
    {
        $what = $this->state['open'][$kind][$token] ?? null;
        if ($what !== null) {
            unset($this->state['open'][$kind][$token]);
            $this->persist();
        }

        return $what;
    }
}
