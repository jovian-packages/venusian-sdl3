<?php

namespace Jovian\Rendering\SDL3\Contracts;

use SDL_Window;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;

/**
 * A kind of surface an SDL3 window is made with, fixed when the window is created. The stager asks it for the window
 * flags it needs, hands it the window once it is made, and the window shows each frame through it.
 */
interface SDL3Surface
{
    /** The SDL_WINDOW_* flags this kind needs on the window, beside the stager's own. */
    public function flags(): int;

    /** Takes the window it shows frames in, once it is made. */
    public function attach(SDL_Window $window): void;

    /** @return list<FormatSpec> the formats a frame can be shown in, the one taken best first */
    public function formats(): array;

    /**
     * Shows $memory in the window: the rects of it that changed.
     *
     * @param list<array{int, int, int, int}> $rects x, y, width, height in pixels
     */
    public function show(PixelMemory $memory, array $rects): void;

    /** The window's size changed: what the kind keeps of the old size is let go. */
    public function resized(): void;

    /** Lets go of everything it made for the window. Nothing is shown after this. */
    public function release(): void;
}
