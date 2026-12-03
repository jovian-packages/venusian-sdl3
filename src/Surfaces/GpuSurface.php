<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use SDL_Window;
use Surface\Engines\PixelMemory;
use Jovian\Rendering\SDL3\SDL3Exception;
use Surface\Contracts\Engines\EngineException;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;

/**
 * The 'sdl3' kind: it lends the SDL_Window itself to the sdl3 GPU driver, which claims it with
 * SDL_ClaimWindowForGPUDevice(), and it shows frames from memory the way the 'surface' kind does. A claimed window has
 * no window surface to blit to, so a window that has lent its place shows no frame, and one asked to show a frame lends
 * it no more, from the moment it is asked.
 */
class GpuSurface implements SDL3Surface
{
    private ?SDL_Window $window = null;

    private bool $lent = false;

    private bool $shows = false;

    public function __construct(private readonly WindowSurface $memory = new WindowSurface()) {}

    public function flags(): int
    {
        return $this->memory->flags();
    }

    public function attach(SDL_Window $window): void
    {
        $this->window = $window;
        $this->memory->attach($window);
    }

    public function formats(): array
    {
        return $this->memory->formats();
    }

    /** @throws SDL3Exception When the window has lent its place, or an SDL call fails. */
    public function show(PixelMemory $memory, array $rects): void
    {
        if ($this->lent) {
            throw SDL3Exception::placeLent('sdl3');
        }

        $this->shows = true;
        $this->memory->show($memory, $rects);
    }

    public function lends(): array
    {
        return [SDL_Window::class];
    }

    /** @throws SDL3Exception When the window has been asked to show a frame. */
    public function lend(string $form): object
    {
        if ($form !== SDL_Window::class || is_null($this->window)) {
            throw EngineException::notLent($form, is_null($this->window) ? [] : $this->lends());
        }
        if ($this->shows) {
            throw SDL3Exception::framesShown('sdl3');
        }

        $this->lent = true;

        return $this->window;
    }

    public function resized(): void
    {
        $this->memory->resized();
    }

    public function release(): void
    {
        $this->memory->release();
        $this->window = null;
    }
}
