<?php

namespace Vipertecpro\Game3dEconomy;

/** Rewarded ads: shown for a reward the player chose (a continue, coins). Simulated in the demo; a real network is the app's. */
interface AdProvider
{
    public function showRewarded(string $placement): AdResult;

    /** True when no real ad is shown: `game3d:doctor --release` warns. */
    public function isSimulated(): bool;
}
