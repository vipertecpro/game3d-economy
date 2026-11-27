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
        // A slot damaged past recovery starts empty, and is said so: a store's restore() gets purchases back.
        $this->state['recovered'] = $loaded->status === SaveStatus::Corrupt;
    }

    public function now(): float
    {
        return ($this->clock)();
    }

    public function persist(): void
    {
        $this->saves->slot(self::SLOT)->write(array_diff_key($this->state, ['recovered' => true]));
    }
}
