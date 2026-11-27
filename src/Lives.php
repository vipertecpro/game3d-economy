<?php

namespace Vipertecpro\Game3dEconomy;

/**
 * Lives that refill one every `refillSeconds` up to `max`, counted from the
 * wall clock, so a refill goes on while the game is closed or killed. A
 * clock set back gains nothing: the refill starts again from then.
 */
final class Lives
{
    public function __construct(private readonly Ledger $ledger) {}

    public function configure(int $max, int $refillSeconds): self
    {
        $lives = &$this->ledger->state['lives'];
        $lives['max'] = max(1, $max);
        $lives['refill'] = max(1, $refillSeconds);
        $lives['count'] = min($lives['max'], $lives['count'] ?? $lives['max']);
        $lives['anchor'] ??= $this->ledger->now();
        $this->ledger->persist();

        return $this;
    }

    public function count(): int
    {
        $this->settle();

        return (int) $this->ledger->state['lives']['count'];
    }

    /** Take a life (false with none left). */
    public function lose(): bool
    {
        $this->settle();
        $lives = &$this->ledger->state['lives'];
        if ($lives['count'] <= 0) {
            return false;
        }
        if ($lives['count'] >= $lives['max']) {
            $lives['anchor'] = $this->ledger->now();  // the refill starts as the first is lost
        }
        $lives['count']--;
        $this->ledger->persist();

        return true;
    }

    public function gain(int $lives = 1): int
    {
        $this->settle();
        $state = &$this->ledger->state['lives'];
        $state['count'] = min($state['max'], $state['count'] + max(0, $lives));
        $this->ledger->persist();

        return (int) $state['count'];
    }

    /** Seconds until the next life, or null when full. */
    public function nextRefillIn(): ?int
    {
        $this->settle();
        $lives = $this->ledger->state['lives'];
        if ($lives['count'] >= $lives['max']) {
            return null;
        }

        return (int) ceil($lives['refill'] - ($this->ledger->now() - $lives['anchor']));
    }

    /** Lives the clock has refilled since the anchor, counted in. */
    private function settle(): void
    {
        if (! isset($this->ledger->state['lives']['max'])) {
            $this->configure(5, 1800);
        }
        $lives = &$this->ledger->state['lives'];
        // An edited save cannot refill every 0 seconds or hold more than the most.
        $lives['refill'] = max(1, (int) ($lives['refill'] ?? 1));
        $lives['max'] = max(1, (int) $lives['max']);
        $lives['count'] = max(0, min($lives['max'], (int) ($lives['count'] ?? 0)));
        $lives['anchor'] = (float) ($lives['anchor'] ?? $this->ledger->now());
        $now = $this->ledger->now();
        if ($now < $lives['anchor']) {
            $lives['anchor'] = $now;  // the clock went back: nothing gained, start again
        }
        if ($lives['count'] >= $lives['max']) {
            return;
        }
        $gained = (int) floor(($now - $lives['anchor']) / $lives['refill']);
        if ($gained <= 0) {
            return;
        }
        $lives['count'] = min($lives['max'], $lives['count'] + $gained);
        $lives['anchor'] = $lives['count'] >= $lives['max'] ? $now : $lives['anchor'] + $gained * $lives['refill'];
        $this->ledger->persist();
    }
}
