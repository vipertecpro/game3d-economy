<?php

namespace Vipertecpro\Game3dEconomy;

use Illuminate\Support\ServiceProvider;
use Vipertecpro\Game3d\Doctor;
use Vipertecpro\Game3d\DoctorFinding;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3dSave\SaveManager;

/**
 * The economy from `config('game3d-economy.products')`, with the demo's
 * FakeStore and SimulatedAds unless the app binds its own Store and
 * AdProvider; `game3d:doctor --release` warns while either is the demo's.
 */
final class EconomyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Ledger::class, fn ($app): Ledger => new Ledger($app->make(SaveManager::class)));
        $this->app->singleton(Catalog::class, fn ($app): Catalog => new Catalog((array) $app['config']->get('game3d-economy.products', [])));
        if (! $this->app->bound(Store::class)) {
            $this->app->singleton(Store::class, fn ($app): Store => new FakeStore($app->make(Catalog::class), $app->make(Ledger::class)));
        }
        if (! $this->app->bound(AdProvider::class)) {
            $this->app->singleton(AdProvider::class, fn ($app): AdProvider => new SimulatedAds($app->make(Ledger::class)));
        }
        $this->app->singleton(Economy::class, fn ($app): Economy => new Economy(
            $app->make(Ledger::class), $app->make(Catalog::class), $app->make(Store::class), $app->make(AdProvider::class),
        ));
    }

    public function boot(): void
    {
        Game3d::kit(new EconomyKit);
        Doctor::extend('economy', fn (Doctor $doctor): iterable => self::check(
            $doctor, fn (): Store => $this->app->make(Store::class), fn (): AdProvider => $this->app->make(AdProvider::class),
        ));
    }

    /**
     * @param  callable(): Store  $store
     * @param  callable(): AdProvider  $ads
     * @return iterable<DoctorFinding>
     */
    public static function check(Doctor $doctor, callable $store, callable $ads): iterable
    {
        if (! $doctor->release) {
            return;
        }
        if ($store()->isDemo()) {
            yield DoctorFinding::warning('economy', 'the demo store is the store in a release build: purchases charge nothing and grant everything (bind a real Store)');
        }
        if ($ads()->isSimulated()) {
            yield DoctorFinding::warning('economy', 'simulated rewarded ads in a release build: bind a real AdProvider, or take the rewards out');
        }
    }
}
