<?php

namespace Jovian\Rendering\SDL3\Frames;

use Surface\Rendering\Frame;
use Surface\Rendering\PixelMemory;
use Surface\Contracts\Rendering\Enums\AlphaModel;
use Surface\Contracts\Rendering\Enums\ChannelOrder;
use Surface\Contracts\Rendering\Frame as FrameContract;
use Surface\Rendering\FrameProvider;
use Surface\Contracts\Rendering\FrameProviderException;

/**
 * Frames in CPU memory SDL allocates: a zeroed SDL_PIXELFORMAT_BGRA32 surface, rows of B, G, R, A bytes on every
 * machine. They are premultiplied: SDL_BLENDMODE_BLEND of a straight color onto one leaves premultiplied bytes, and so
 * do the libraries that draw in place on the other providers' frames. An SDL3Surface owns the surface and destroys it
 * when the PixelMemory goes: SDL frees no surface on its own.
 */
final class SDL3CPUFrameProvider extends FrameProvider
{
    /** The widest row SDL's int pitch holds: past it, SDL_CreateSurface answers a surface with a wrong pitch. */
    private const int WIDEST = 536870911;

    public function __construct(array $config = [])
    {
        parent::__construct($config, 'sdl3.backend.frames');
        extension_loaded('sdl3') || throw FrameProviderException::extensionMissing($this->name(), 'sdl3');
    }

    public function name(): string
    {
        return 'sdl3';
    }

    public function frame(int $width, int $height): FrameContract
    {
        $limits = 'each side is at least 1, a row at most '.self::WIDEST.' pixels, in memory there is room for';
        if ($width < 1 || $height < 1 || $width > self::WIDEST) {
            throw FrameProviderException::cannotMakeFrame($this->name(), $width, $height, $limits);
        }
        $rgba = ($this->config['channel_order'] ?? null) === 'rgba';
        $surface = SDL_CreateSurface($width, $height, $rgba ? SDL_PIXELFORMAT_RGBA32 : SDL_PIXELFORMAT_BGRA32);
        if ($surface === null || $surface->pixels() === 0) {
            $surface === null || SDL_DestroySurface($surface);
            throw FrameProviderException::cannotMakeFrame($this->name(), $width, $height, $limits);
        }

        return new Frame(new PixelMemory(
            $surface->pixels(),
            $width,
            $height,
            $surface->pitch(),
            $rgba ? ChannelOrder::RGBA : ChannelOrder::BGRA,
            AlphaModel::PREMULTIPLIED,
            new SDL3Surface($surface),
        ));
    }
}
