<?php

namespace Jovian\Rendering\SDL3;

use Surface\Contracts\Windows\WindowException;

/** What the SDL3 stager refuses, each by name. */
class SDL3Exception extends WindowException
{
    /** An SDL call answered false or nothing: its name and SDL_GetError(). */
    public static function failed(string $call): self
    {
        return new self("{$call}() failed: ".SDL_GetError());
    }
}
