<?php

namespace Jovian\Rendering\SDL3\Frames;

use SDL_Surface;

/** The owner of a frame's SDL surface: destroys it when the last holder of the frame's memory lets go. */
final class SDL3Surface
{
    public function __construct(
        public readonly SDL_Surface $surface,
    ) {}

    public function __destruct()
    {
        SDL_DestroySurface($this->surface);
    }
}
