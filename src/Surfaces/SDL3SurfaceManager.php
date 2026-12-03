<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use Voyager\NutsAndBolts\Manager;
use Jovian\Rendering\SDL3\SDL3Exception;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;
use Jovian\Rendering\SDL3\Contracts\PreparesSDL3;

/**
 * The kinds of surface an SDL3 window is made with: 'surface', 'sdl3', 'metal', 'opengl' and 'vulkan'; the default is the one sdl3.surface names. Each window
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

    /** Lets every kind that needs something of SDL before its video starts set it: called once, as the stager starts it. */
    public function prepare(): void
    {
        foreach ($this->preparing() as $kind) {
            $kind::beforeSdlStarts();
        }
    }

    /** @return list<class-string<PreparesSDL3>> */
    private function preparing(): array
    {
        return [OpenGLSurface::class];
    }

    protected function createSurfaceDriver(): SDL3Surface
    {
        return new WindowSurface();
    }

    protected function createSdl3Driver(): SDL3Surface
    {
        return new GpuSurface();
    }

    /** @throws SDL3Exception Without ext-opengl. */
    protected function createOpenglDriver(): SDL3Surface
    {
        if (! extension_loaded('opengl')) {
            throw SDL3Exception::extensionMissing('opengl', 'opengl');
        }

        return new OpenGLSurface();
    }

    /** @throws SDL3Exception Without ext-vulkan. */
    protected function createVulkanDriver(): SDL3Surface
    {
        if (! extension_loaded('vulkan')) {
            throw SDL3Exception::extensionMissing('vulkan', 'vulkan');
        }

        return new VulkanSurface();
    }

    /** @throws SDL3Exception Without ext-metal. */
    protected function createMetalDriver(): SDL3Surface
    {
        if (! extension_loaded('metal')) {
            throw SDL3Exception::metalMissing();
        }

        return new MetalSurface();
    }
}
