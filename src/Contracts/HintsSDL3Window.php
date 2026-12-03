<?php

namespace Jovian\Rendering\SDL3\Contracts;

/** A kind of surface that sets something SDL reads as it makes the window. */
interface HintsSDL3Window
{
    /** Sets what SDL reads as it makes this kind's window; asked after SDL's video started, before SDL_CreateWindow(). */
    public function hint(): void;
}
