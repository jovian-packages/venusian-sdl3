<?php

declare(strict_types=1);

use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Core\Providers\TopsideServiceProvider;
use Jovian\Rendering\SDL3\Providers\VenusianSdl3ServiceProvider;

if (! extension_loaded('sdl3')) {
    throw new RuntimeException('venusian-sdl3 tests need ext-sdl3 loaded.');
}

/*
| Every test gets a fresh framework core with topside and this package registered, with 'sdl3' named as the stager and
| as the GPU driver. A window a test opens is hidden: nobody sees it. The GPU tests open no window.
*/
pest()->beforeEach(function (): void {
    $this->app = sdl3App();
})->in(__DIR__);

/**
 * A booted framework core with topside's providers and this package's, over $config.
 */
function sdl3App(array $config = []): RenderedInstance
{
    $app = new RenderedInstance(sys_get_temp_dir());
    $app->registerInstance('config', new Repository(array_replace_recursive([
        'app' => ['name' => 'venusian-sdl3-tests'],
        'windows' => ['default' => 'sdl3'],
        'gpu' => ['default' => 'sdl3'],
    ], $config)));
    $app->register(TopsideServiceProvider::class);
    $app->register(VenusianSdl3ServiceProvider::class);
    $app->boot();

    return $app;
}

require_once __DIR__.'/Support/card.php';
