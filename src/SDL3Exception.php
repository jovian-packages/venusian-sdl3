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

    public static function extensionMissing(string $kind, string $extension): self
    {
        return new self("The '{$kind}' kind of surface needs ext-{$extension}, which is not loaded.");
    }

    public static function contextNotCurrent(): self
    {
        return new self("The 'opengl' kind of surface could not make its window's context current to lend it.");
    }

    public static function handleMissing(string $property): self
    {
        return new self("The 'vulkan' kind of surface cannot lend this window: SDL gives it no {$property}.");
    }

    public static function metalMissing(): self
    {
        return new self("The 'metal' kind of surface needs ext-metal, which is not loaded.");
    }

    public static function placeLent(string $kind): self
    {
        return new self("The '{$kind}' kind of surface has lent this window's place, so it shows no frame on it.");
    }

    public static function framesShown(string $kind): self
    {
        return new self("The '{$kind}' kind of surface was asked to show a frame on this window, so it lends the place no more.");
    }

    public static function showsNoMemory(string $kind): self
    {
        return new self("The '{$kind}' kind of surface shows no pixel memory: it lends its place.");
    }
}
