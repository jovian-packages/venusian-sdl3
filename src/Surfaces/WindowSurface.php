<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use SDL_Rect;
use SDL_Window;
use SDL_Surface;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Engines\EngineException;
use Jovian\Rendering\SDL3\SDL3Exception;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;

/**
 * The 'surface' kind, SDL's own way to show memory: for each frame, a surface made over the frame's address with no
 * blending, blitted to the window's surface, the changed rects only, then those rects updated on the window. SDL
 * converts to the window surface's format itself. The frame's surface owns nothing and is destroyed after the frame.
 * The window's surface is asked for again after a change of size, as SDL makes a new one.
 *
 * What a frame can come in is said in one place, uploads(): each format with the SDL pixel format whose bytes it is.
 */
class WindowSurface implements SDL3Surface
{
    private ?SDL_Window $window = null;

    private ?SDL_Surface $target = null;

    public function flags(): int
    {
        return 0;
    }

    public function attach(SDL_Window $window): void
    {
        $this->window = $window;
    }

    public function formats(): array
    {
        return array_column($this->uploads(), 0);
    }

    /**
     * @throws SDL3Exception When an SDL call fails.
     */
    public function show(PixelMemory $memory, array $rects): void
    {
        $format = array_find($this->uploads(), static fn (array $upload): bool => $upload[0]->equals($memory->format))[1];
        $this->target ??= SDL_GetWindowSurface($this->window) ?? throw SDL3Exception::failed('SDL_GetWindowSurface');

        $frame = SDL_CreateSurfaceFrom($memory->width, $memory->height, $format, $memory->address, $memory->stride)
            ?? throw SDL3Exception::failed('SDL_CreateSurfaceFrom');

        try {
            SDL_SetSurfaceBlendMode($frame, SDL_BLENDMODE_NONE) || throw SDL3Exception::failed('SDL_SetSurfaceBlendMode');
            $updated = [];
            foreach ($rects as [$x, $y, $width, $height]) {
                $rect = new SDL_Rect($x, $y, $width, $height);
                SDL_BlitSurface($frame, $rect, $this->target, $rect) || throw SDL3Exception::failed('SDL_BlitSurface');
                $updated[] = $rect;
            }
            SDL_UpdateWindowSurfaceRects($this->window, $updated, count($updated)) || throw SDL3Exception::failed('SDL_UpdateWindowSurfaceRects');
        } finally {
            SDL_DestroySurface($frame);
        }
    }

    public function lends(): array
    {
        return [];
    }

    public function lend(string $form): object
    {
        throw EngineException::notLent($form, []);
    }

    public function resized(): void
    {
        $this->target = null;
    }

    public function release(): void
    {
        $this->target = null;
        $this->window = null;
    }

    /**
     * What a frame can come in, the format taken best first: premultiplied BGRA as SDL_PIXELFORMAT_BGRA32 and
     * premultiplied RGBA as SDL_PIXELFORMAT_RGBA32, SDL's names for those bytes in that order in memory.
     *
     * @return list<array{FormatSpec, int}>
     */
    private function uploads(): array
    {
        return [
            [FormatSpec::bgra8Premultiplied(), SDL_PIXELFORMAT_BGRA32],
            [FormatSpec::rgba8Premultiplied(), SDL_PIXELFORMAT_RGBA32],
        ];
    }
}
