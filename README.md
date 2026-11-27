# game3d-economy

A game's economy for games made with game3d: a wallet, lives that refill
on the clock, things owned (earned or bought), a store interface and
rewarded ads. PHP only, MIT. It saves through game3d-save, in its own slot.

```php
use Vipertecpro\Game3dEconomy\{Economy, GrantSource};

$economy = app(Economy::class);
$economy->wallet()->spend('coins', 120);
$economy->lives()->configure(5, 1800)->lose();
$economy->entitlements()->grant('hero.ninja', GrantSource::Earned);

$result = $economy->store()->purchase('coins_500');   // Pending: show $result->sheet
$economy->complete($economy->store()->confirm($result->sheet->token));
```

Products come from `config('game3d-economy.products')`: `consumable` products give coins, `entitlement` products give a flag, and `subscription` products give a flag for a number of days.

- **Demo store:** `FakeStore` charges nothing. Every sheet it opens is labelled "Demo store, no money is charged".
- **Demo ads:** `SimulatedAds` stands in for rewarded ads, labelled "Simulated ad".
- **Release builds:** `game3d:doctor --release` warns while either demo is active.
- **Real stores and ads:** bind your own `Store` and `AdProvider`.
- **Lives:** they refill on wall-clock time, so a refill goes on while the game is closed. A clock set back gains nothing.
- **Owned flags:** a flag both earned and bought stays owned after a refund.
- **Lost saves:** if the economy's save is damaged past recovery, `wasLost()` says so, so the game can offer a restore.
