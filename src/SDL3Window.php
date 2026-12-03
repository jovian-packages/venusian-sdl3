<?php

namespace Jovian\Rendering\SDL3;

use SDL_Window;
use Surface\Engines\PixelMemory;
use Surface\Windows\StagedWindow;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;

/**
 * An SDL3 window: its size is SDL's window size, its pixel size SDL's size in pixels, and its scale SDL's pixel
 * density, the ratio of the two; its formats, the showing of a frame and the place it lends are its kind of surface's. The stager hands it
 * its own events: a close request closes it, and a change of size, pixel size or display scale calls sizeChanged().
 */
class SDL3Window extends StagedWindow
{
    private ?SDL_Window $native;

    public function __construct(
        SDL_Window $native,
        private readonly SDL3Surface $surface,
        private string $title,
    ) {
        $this->native = $native;
    }

    /** The SDL window, while it is open. */
    public function native(): ?SDL_Window
    {
        return $this->native;
    }

    /** The id SDL's events carry for this window; 0 once it is closed. */
    public function id(): int
    {
        return is_null($this->native) ? 0 : SDL_GetWindowID($this->native);
    }

    public function title(): string
    {
        return $this->title;
    }

    /** @throws SDL3Exception When SDL cannot set it. */
    public function setTitle(string $title): static
    {
        $this->guardLive();

        SDL_SetWindowTitle($this->native, $title) || throw SDL3Exception::failed('SDL_SetWindowTitle');
        $this->title = $title;

        return $this;
    }

    /** @return array{int, int} */
    public function size(): array
    {
        if (is_null($this->native)) {
            return [0, 0];
        }

        SDL_GetWindowSize($this->native, $width, $height) || throw SDL3Exception::failed('SDL_GetWindowSize');

        return [$width, $height];
    }

    /** @throws SDL3Exception When SDL cannot resize it. */
    public function resize(int $width, int $height): static
    {
        $this->guardLive();

        SDL_SetWindowSize($this->native, $width, $height) || throw SDL3Exception::failed('SDL_SetWindowSize');

        return $this;
    }

    /** @throws SDL3Exception When SDL cannot show it. */
    public function show(): static
    {
        $this->guardLive();

        SDL_ShowWindow($this->native) || throw SDL3Exception::failed('SDL_ShowWindow');

        return $this;
    }

    /** @throws SDL3Exception When SDL cannot hide it. */
    public function hide(): static
    {
        $this->guardLive();

        SDL_HideWindow($this->native) || throw SDL3Exception::failed('SDL_HideWindow');

        return $this;
    }

    /** Lets go of the surface, destroys the window in SDL and says it is closed. Nothing happens the second time. */
    public function close(): void
    {
        if (is_null($this->native)) {
            return;
        }

        $native = $this->native;
        $this->native = null;
        $this->surface->release();
        SDL_DestroyWindow($native);

        $this->closed();
    }

    /** SDL says the window's size, pixel size or display scale changed. */
    public function resized(): void
    {
        $this->surface->resized();
        $this->sizeChanged();
    }

    protected function readPixelSize(): array
    {
        if (is_null($this->native)) {
            return [0, 0];
        }

        SDL_GetWindowSizeInPixels($this->native, $width, $height) || throw SDL3Exception::failed('SDL_GetWindowSizeInPixels');

        return [$width, $height];
    }

    protected function readScale(): float
    {
        if (is_null($this->native)) {
            return 1.0;
        }

        $density = SDL_GetWindowPixelDensity($this->native);

        return $density > 0.0 ? $density : throw SDL3Exception::failed('SDL_GetWindowPixelDensity');
    }

    protected function readFormats(): array
    {
        return $this->surface->formats();
    }

    protected function readLends(): array
    {
        return $this->surface->lends();
    }

    protected function lendPlace(string $form): object
    {
        return $this->surface->lend($form);
    }

    protected function applyMemory(PixelMemory $memory, array $rects): void
    {
        $this->surface->show($memory, $rects);
    }
}
