<?php

use Vipertecpro\Game3d\Doctor;
use Vipertecpro\Game3d\DoctorLevel;
use Vipertecpro\Game3d\KitRegistry;
use Vipertecpro\Game3dEconomy\Catalog;
use Vipertecpro\Game3dEconomy\Economy;
use Vipertecpro\Game3dEconomy\EconomyKit;
use Vipertecpro\Game3dEconomy\EconomyServiceProvider;
use Vipertecpro\Game3dEconomy\FakeStore;
use Vipertecpro\Game3dEconomy\GrantSource;
use Vipertecpro\Game3dEconomy\Ledger;
use Vipertecpro\Game3dEconomy\PurchaseStatus;
use Vipertecpro\Game3dEconomy\SimulatedAds;
use Vipertecpro\Game3dSave\FileStore;
use Vipertecpro\Game3dSave\SaveManager;

function economyAt(string $dir, Closure $clock, array &$sent = []): Economy
{
    $ledger = new Ledger(new SaveManager(new FileStore($dir)), $clock);
    $catalog = new Catalog([
        'coins_500' => ['type' => 'consumable', 'title' => '500 coins', 'coins' => ['coins' => 500]],
        'ninja' => ['type' => 'entitlement', 'title' => 'Ninja', 'grants' => 'hero.ninja'],
        'vip' => ['type' => 'subscription', 'title' => 'VIP', 'grants' => 'vip', 'days' => 30],
    ]);

    return new Economy($ledger, $catalog, new FakeStore($catalog, $ledger), new SimulatedAds($ledger), function (string $e, array $d) use (&$sent) {
        $sent[] = [$e, $d];
    });
}

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/game3d-economy-'.bin2hex(random_bytes(6));
    mkdir($this->dir);
    $this->now = 1_000_000.0;
    $this->sent = [];
    $this->economy = economyAt($this->dir, fn (): float => $this->now, $this->sent);
});

it('spends only what the wallet holds, never below nothing', function () {
    $w = $this->economy->wallet();
    $w->add('coins', 100);

    expect($w->spend('coins', 30))->toBeTrue()
        ->and($w->spend('coins', 80))->toBeFalse()
        ->and($w->spend('coins', -5))->toBeFalse()
        ->and($w->balance('coins'))->toBe(70)
        ->and($w->balance('gems'))->toBe(0);
});

it('refills lives on the wall clock, one a refill, up to the most, and gains nothing when the clock goes back', function () {
    $lives = $this->economy->lives()->configure(5, 600);
    $lives->lose();
    $lives->lose();
    $lives->lose();
    $this->now += 1300;  // two refills and a bit
    $afterTwo = $lives->count();
    $wait = $lives->nextRefillIn();
    $this->now -= 5000;  // the clock set back
    $back = $lives->count();
    $this->now += 100000;

    expect($afterTwo)->toBe(4)->and($wait)->toBe(500)->and($back)->toBe(4)
        ->and($lives->count())->toBe(5)->and($lives->nextRefillIn())->toBeNull();
});

it('refuses a life with none left', function () {
    $lives = $this->economy->lives()->configure(1, 60);

    expect($lives->lose())->toBeTrue()->and($lives->lose())->toBeFalse();
});

it('owns a flag earned or bought, and a refund takes back only the bought', function () {
    $e = $this->economy->entitlements();
    $e->grant('hero.ninja', GrantSource::Earned);
    $e->grant('hero.ninja', GrantSource::Bought);
    $e->revoke('hero.ninja', GrantSource::Bought);
    $kept = $e->has('hero.ninja');
    $e->revoke('hero.ninja', GrantSource::Earned);

    expect($kept)->toBeTrue()->and($e->has('hero.ninja'))->toBeFalse();
});

it('sells through a sheet labelled as the demo store, and grants only when confirmed', function () {
    /** @var FakeStore $store */
    $store = $this->economy->store();
    $pending = $store->purchase('coins_500');
    $cancelled = $store->cancel($store->purchase('coins_500')->sheet->token);

    expect($pending->status)->toBe(PurchaseStatus::Pending)
        ->and($pending->sheet->label)->toBe('Demo store, no money is charged')
        ->and($this->economy->complete($cancelled))->toBeFalse()
        ->and($this->economy->complete($store->confirm($pending->sheet->token)))->toBeTrue()
        ->and($this->economy->wallet()->balance('coins'))->toBe(500)
        ->and($this->sent)->toBe([['purchased', ['product' => 'coins_500']]])
        ->and($store->confirm($pending->sheet->token)->status)->toBe(PurchaseStatus::Failed)
        ->and($store->purchase('nope')->status)->toBe(PurchaseStatus::Failed)
        ->and($store->isDemo())->toBeTrue();
});

it('restores what was bought, a subscription only while it runs', function () {
    $store = $this->economy->store();
    $this->economy->complete($store->confirm($store->purchase('ninja')->sheet->token));
    $this->economy->complete($store->confirm($store->purchase('vip')->sheet->token));
    $both = $store->restore();
    $this->now += 86400 * 31;

    expect($both)->toBe(['ninja', 'vip'])->and($store->restore())->toBe(['ninja'])
        ->and($store->subscription('vip')->active)->toBeFalse()
        ->and($this->economy->entitlements()->has('vip'))->toBeFalse()
        ->and($this->economy->entitlements()->has('hero.ninja'))->toBeTrue();
});

it('gives a rewarded ad\'s reward only when watched to the end, the sheet labelled as simulated', function () {
    $ads = $this->economy->ads();
    $shown = $ads->showRewarded('continue');
    $skipped = $ads->skip($ads->showRewarded('continue')->sheet->token);

    expect($shown->sheet->label)->toBe('Simulated ad')
        ->and($this->economy->reward($skipped, ['coins' => 50]))->toBeFalse()
        ->and($this->economy->reward($ads->finish($shown->sheet->token), ['coins' => 50]))->toBeTrue()
        ->and($this->economy->wallet()->balance('coins'))->toBe(50);
});

it('keeps it all in its own save slot, across a restart', function () {
    $this->economy->wallet()->add('coins', 42);
    $this->economy->entitlements()->grant('hero.ninja', GrantSource::Earned);
    $this->economy->lives()->configure(3, 60)->lose();
    $again = economyAt($this->dir, fn (): float => $this->now);

    expect($again->wallet()->balance('coins'))->toBe(42)
        ->and($again->entitlements()->has('hero.ninja'))->toBeTrue()
        ->and($again->lives()->count())->toBe(2)
        ->and($again->wasLost())->toBeFalse()
        ->and(file_exists($this->dir.'/economy'))->toBeTrue();
});

it('says when the saved economy was lost, so the game can offer a restore', function () {
    $this->economy->wallet()->add('coins', 1);
    $this->economy->wallet()->add('coins', 1);
    file_put_contents($this->dir.'/economy', 'x');
    file_put_contents($this->dir.'/economy.bak', 'y');

    expect(economyAt($this->dir, fn (): float => $this->now)->wasLost())->toBeTrue();
});

it('warns in a release build while the store or the ads are the demo\'s, and says nothing otherwise', function () {
    $store = fn () => $this->economy->store();
    $ads = fn () => $this->economy->ads();
    $release = iterator_to_array(EconomyServiceProvider::check(new Doctor('/tmp', '/tmp', [], [], true), $store, $ads), false);
    $debug = iterator_to_array(EconomyServiceProvider::check(new Doctor('/tmp', '/tmp', [], [], false), $store, $ads), false);

    expect($release)->toHaveCount(2)->and($release[0]->level)->toBe(DoctorLevel::Warning)
        ->and($release[0]->message)->toContain('demo store')->and($debug)->toBe([]);
});

it('registers as the kit `economy` and is listed by game3d:doctor', function () {
    KitRegistry::add(new EconomyKit);
    $app = $this->dir.'/app';
    mkdir($app.'/vendor/composer', 0777, true);
    file_put_contents($app.'/vendor/composer/installed.json', json_encode(['packages' => [[
        'name' => 'vipertecpro/game3d-economy', 'version' => '0.1.0', 'require' => ['vipertecpro/game3d' => '0.1.0'],
        'extra' => ['game3d' => ['kit' => EconomyKit::class]],
    ]]]));
    $findings = (new Doctor($app, $app, [], [], false, ['vipertecpro/game3d' => '0.1.0']))->findings(['addons']);

    expect(KitRegistry::all())->toHaveKey('economy')
        ->and(array_filter($findings, fn ($f) => str_contains($f->message, 'vipertecpro/game3d-economy') && $f->level === DoctorLevel::Ok))->not->toBeEmpty();
});

it('lets a subscription\'s flag go when the subscription ends, unless it was also earned', function () {
    $store = $this->economy->store();
    $this->economy->complete($store->confirm($store->purchase('vip')->sheet->token));
    $during = $this->economy->entitlements()->has('vip');
    $this->now += 86400 * 31;
    $after = $this->economy->entitlements()->has('vip');
    $this->economy->entitlements()->grant('vip', GrantSource::Earned);

    expect($during)->toBeTrue()->and($after)->toBeFalse()->and($this->economy->entitlements()->has('vip'))->toBeTrue();
});

it('finishes a sheet opened in another request: what is open is saved, not held in memory', function () {
    $sheet = $this->economy->store()->purchase('coins_500')->sheet;
    $ad = $this->economy->ads()->showRewarded('continue')->sheet;
    $later = economyAt($this->dir, fn (): float => $this->now);

    expect($later->complete($later->store()->confirm($sheet->token)))->toBeTrue()
        ->and($later->reward($later->ads()->finish($ad->token), ['coins' => 5]))->toBeTrue()
        ->and($later->wallet()->balance('coins'))->toBe(505);
});

it('grants a completed purchase once, however often it is handed in', function () {
    $store = $this->economy->store();
    $done = $store->confirm($store->purchase('coins_500')->sheet->token);
    $this->economy->complete($done);

    expect($this->economy->complete($done))->toBeFalse()->and($this->economy->wallet()->balance('coins'))->toBe(500);
});

it('does not give back on restore what was refunded', function () {
    $store = $this->economy->store();
    $this->economy->complete($store->confirm($store->purchase('ninja')->sheet->token));
    $this->economy->refund('ninja');

    expect($this->economy->restore())->toBe([])->and($this->economy->entitlements()->has('hero.ninja'))->toBeFalse();
});

it('sends its events to whatever the app hands it', function () {
    $sent = [];
    $this->economy->onEvent(function (string $e, array $d) use (&$sent) {
        $sent[] = $e;
    });
    $ads = $this->economy->ads();
    $this->economy->reward($ads->finish($ads->showRewarded('x')->sheet->token));

    expect($sent)->toBe(['rewarded']);
});

it('survives a save edited to refill lives every 0 seconds', function () {
    (new SaveManager(new FileStore($this->dir)))->slot('economy')->write(['lives' => ['max' => 3, 'refill' => 0, 'count' => 1, 'anchor' => $this->now - 50]]);

    expect(economyAt($this->dir, fn (): float => $this->now)->lives()->count())->toBeInt();
});

it('says a save recovered from its backup may be missing the last change', function () {
    $this->economy->wallet()->add('coins', 1);
    $this->economy->wallet()->add('coins', 1);
    file_put_contents($this->dir.'/economy', 'x');

    expect(economyAt($this->dir, fn (): float => $this->now)->wasLost())->toBeTrue();
});

it('leaves its slot alone when the game migrates its own', function () {
    $saves = new SaveManager(new FileStore($this->dir));
    $this->economy->wallet()->add('coins', 9);
    $saves->schema(2)->migrate(1, fn (array $d): array => []);
    $ledger = new Ledger($saves, fn (): float => $this->now);

    expect($ledger->state['wallet']['coins'] ?? null)->toBe(9);
});
