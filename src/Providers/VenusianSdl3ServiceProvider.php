<?php

namespace Jovian\Rendering\SDL3\Providers;

use Surface\Gpu\Gpu;
use Surface\Windows\Windows;
use Jovian\Rendering\SDL3\SDL3Stager;
use Voyager\Contracts\Core\FrameworkCore;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\Rendering\SDL3\Gpu\SDL3GpuDriver;
use Jovian\Rendering\SDL3\Surfaces\SDL3SurfaceManager;

/**
 * Merges the package's config, the kind of surface an SDL3 window is made with; registers the package's surface manager
 * as sdl3.surfaces; registers the 'sdl3' stager with topside's windows and the 'sdl3' driver with its GPU component.
 * Registering builds nothing.
 */
class VenusianSdl3ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->registerSingleton('sdl3.surfaces', fn (FrameworkCore $app) => new SDL3SurfaceManager($app));
        $this->app->alias('sdl3.surfaces', SDL3SurfaceManager::class);
    }

    public function boot(): void
    {
        $source = realpath($raw = __DIR__.'/../../config/sdl3.php') ?: $raw;
        $this->publishes([$source => $this->app->configPath('sdl3.php')], 'sdl3-config');
        $this->mergeConfigFrom($source, 'sdl3');

        Windows::extend('sdl3', fn (FrameworkCore $app) => new SDL3Stager($app->make('sdl3.surfaces')));
        Gpu::extend('sdl3', fn () => new SDL3GpuDriver());
    }
}
