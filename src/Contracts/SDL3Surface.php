<?php

namespace Jovian\Rendering\SDL3\Contracts;

use SDL_Window;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Engines\EngineException;

/**
 * A kind of surface an SDL3 window is made with, fixed when the window is created. The stager asks it for the window
 * flags it needs and hands it the window once it is made. A kind shows frames from memory, or lends the window's place
 * to a GPU driver, or both.
 */
interface SDL3Surface
{
    /** The SDL_WINDOW_* flags this kind needs on the window, beside the stager's own. */
    public function flags(): int;

    /** Takes the window it shows frames in, once it is made. */
    public function attach(SDL_Window $window): void;

    /** @return list<FormatSpec> the formats a frame can be shown in, the one taken best first; none when it shows no memory */
    public function formats(): array;

    /**
     * Shows $memory in the window: the rects of it that changed.
     *
     * @param list<array{int, int, int, int}> $rects x, y, width, height in pixels
     */
    public function show(PixelMemory $memory, array $rects): void;

    /** @return list<class-string> the forms it lends the window's place in, most wanted first; none when it lends nothing */
    public function lends(): array;

    /**
     * The window's place in $form: the same object each time while the window lives.
     *
     * @param class-string $form
     * @throws EngineException When it does not lend the place in that form.
     */
    public function lend(string $form): object;

    /** The window's size changed: what the kind keeps of the old size is let go, and a place it lends is sized to the window. */
    public function resized(): void;

    /** Lets go of everything it made for the window. Nothing is shown or lent after this. */
    public function release(): void;
}
