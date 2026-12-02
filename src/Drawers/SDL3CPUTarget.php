<?php

namespace Jovian\Rendering\SDL3\Drawers;

use SDL_Renderer;
use SDL_Surface;
use SDL_Texture;
use Surface\Contracts\Rendering\Enums\ChannelOrder;
use Surface\Contracts\Rendering\PixelMemory;

/**
 * What SDL needs to draw into a memory: a surface over its address, a software renderer on that surface, and the
 * 1x1 white texture its geometry carries. Made once a memory and destroyed in SDL's order: texture, renderer, surface.
 * The surface is over memory it does not own, so destroying it frees no pixel.
 */
final class SDL3CPUTarget
{
    public readonly SDL_Surface $surface;

    public readonly SDL_Renderer $renderer;

    public readonly SDL_Texture $texture;

    public function __construct(PixelMemory $memory, int $blendMode)
    {
        $this->surface = SDL_CreateSurfaceFrom($memory->width, $memory->height, $memory->order === ChannelOrder::RGBA ? SDL_PIXELFORMAT_RGBA32 : SDL_PIXELFORMAT_BGRA32, $memory->address, $memory->stride);
        $this->renderer = SDL_CreateSoftwareRenderer($this->surface);

        $white = SDL_CreateSurface(1, 1, SDL_PIXELFORMAT_BGRA32);
        SDL_FillSurfaceRect($white, null, 0xFFFFFFFF);
        $this->texture = SDL_CreateTextureFromSurface($this->renderer, $white);
        SDL_DestroySurface($white);
        SDL_SetTextureBlendMode($this->texture, $blendMode);
    }

    public function __destruct()
    {
        SDL_DestroyTexture($this->texture);
        SDL_DestroyRenderer($this->renderer);
        SDL_DestroySurface($this->surface);
    }
}
