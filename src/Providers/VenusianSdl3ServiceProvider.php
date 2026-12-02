<?php

namespace Jovian\Rendering\SDL3\Providers;

use Jovian\Rendering\SDL3\Drawers\SDL3CPUDrawer;
use Jovian\Rendering\SDL3\Frames\SDL3CPUFrameProvider;
use Surface\Rendering\Managers\DrawerManager;
use Surface\Rendering\Managers\FrameManager;
use Voyager\NutsAndBolts\ServiceProvider;

class VenusianSdl3ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->callAfterResolving('rendering.frames', function (FrameManager $frames): void {
            $frames->extend('sdl3', fn () => new SDL3CPUFrameProvider());
        });

        $this->callAfterResolving('rendering.drawers', function (DrawerManager $drawers): void {
            $drawers->extend('sdl3', fn () => new SDL3CPUDrawer());
        });
    }

    public function boot(): void
    {
        $source = realpath($raw = __DIR__.'/../../config/sdl3.php') ?: $raw;
        $this->publishes([$source => $this->app->configPath('sdl3.php')], 'sdl3-config');
        $this->mergeConfigFrom($source, 'sdl3');
    }
}
