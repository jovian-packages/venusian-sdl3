<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use SDL_Window;
use CAMetalLayer;
use SDL_MetalView;
use Surface\Engines\PixelMemory;
use Jovian\Rendering\SDL3\SDL3Exception;
use Surface\Contracts\Engines\EngineException;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;

/**
 * The 'metal' kind: the window is made with SDL_WINDOW_METAL, SDL_Metal_CreateView() gives it a CAMetalLayer-backed
 * view, and the layer from SDL_Metal_GetLayer() is lent to the metal GPU driver. Its device and pixel format are the
 * driver's to set. SDL keeps the layer's drawable size and contents scale itself: the view's early window event watch
 * calls updateDrawableSize on SDL_EVENT_WINDOW_PIXEL_SIZE_CHANGED, so this kind sets neither
 * (https://github.com/libsdl-org/SDL/blob/release-3.4.4/src/video/cocoa/SDL_cocoametalview.m#L35-L52 and
 * https://github.com/libsdl-org/SDL/blob/release-3.4.4/src/video/cocoa/SDL_cocoametalview.m#L113-L128).
 * It shows no memory. Needs ext-metal.
 */
class MetalSurface implements SDL3Surface
{
    private ?SDL_MetalView $view = null;

    private ?CAMetalLayer $layer = null;

    public function flags(): int
    {
        return SDL_WINDOW_METAL;
    }

    /** @throws SDL3Exception When SDL cannot make the view or its layer. */
    public function attach(SDL_Window $window): void
    {
        $this->view = SDL_Metal_CreateView($window) ?? throw SDL3Exception::failed('SDL_Metal_CreateView');
        $this->layer = CAMetalLayer::fromPointer(SDL_Metal_GetLayer($this->view)) ?? throw SDL3Exception::failed('SDL_Metal_GetLayer');
    }

    public function formats(): array
    {
        return [];
    }

    /** @throws SDL3Exception Always: this kind lends its place and shows no memory. */
    public function show(PixelMemory $memory, array $rects): void
    {
        throw SDL3Exception::showsNoMemory('metal');
    }

    public function lends(): array
    {
        return [CAMetalLayer::class];
    }

    public function lend(string $form): object
    {
        if ($form !== CAMetalLayer::class || is_null($this->layer)) {
            throw EngineException::notLent($form, is_null($this->layer) ? [] : $this->lends());
        }

        return $this->layer;
    }

    public function resized(): void {}

    /** The view goes before the window, as SDL_Metal_DestroyView asks. */
    public function release(): void
    {
        if (is_null($this->view)) {
            return;
        }

        $this->layer = null;
        SDL_Metal_DestroyView($this->view);
        $this->view = null;
    }
}
