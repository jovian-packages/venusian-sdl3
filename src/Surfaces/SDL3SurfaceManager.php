<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use Voyager\NutsAndBolts\Manager;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;

/**
 * The kinds of surface an SDL3 window is made with: 'surface'; the default is the one sdl3.surface names. Each window
 * gets a surface of its own, so surface() makes a new one each time and keeps none.
 */
class SDL3SurfaceManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return config('sdl3.surface');
    }

    /** A new surface of the kind named $kind; null is the one sdl3.surface names. */
    public function surface(?string $kind = null): SDL3Surface
    {
        return $this->createDriver($kind ?? $this->getDefaultDriver());
    }

    protected function createSurfaceDriver(): SDL3Surface
    {
        return new WindowSurface();
    }
}
