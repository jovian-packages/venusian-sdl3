<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use SDL_Window;
use EGLContext;
use SDL_GLContext;
use CGLContextObj;
use Surface\Engines\PixelMemory;
use Jovian\Rendering\SDL3\SDL3Exception;
use Surface\Contracts\Engines\EngineException;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;
use Jovian\Rendering\SDL3\Contracts\PreparesSDL3;
use Jovian\Rendering\SDL3\Contracts\HintsSDL3Window;

/**
 * The 'opengl' kind: the window is made with SDL_WINDOW_OPENGL and given a context of SDL's, OpenGL 3.2 core on macOS,
 * OpenGL ES 3.0 through EGL on Linux, which it lends to the opengl GPU driver: a CGLContextObj on macOS, an EGLContext
 * on Linux, made current at every lend. SDL sizes the context's drawable with the window. It shows no memory. Needs
 * ext-opengl.
 */
class OpenGLSurface implements SDL3Surface, PreparesSDL3, HintsSDL3Window
{
    private ?SDL_Window $window = null;

    private ?SDL_GLContext $context = null;

    /** The context as lent, once it has been. */
    private ?object $lent = null;

    /** On Linux SDL is told to go through EGL, which X11 reads as video starts; nothing without ext-opengl. */
    public static function beforeSdlStarts(): void
    {
        if (PHP_OS_FAMILY === 'Linux' && extension_loaded('opengl')) {
            SDL_SetHint(SDL_HINT_VIDEO_FORCE_EGL, '1');
        }
    }

    /** @throws SDL3Exception When SDL refuses an attribute. */
    public function hint(): void
    {
        $attributes = self::cocoa()
            ? [SDL_GL_CONTEXT_PROFILE_MASK => SDL_GL_CONTEXT_PROFILE_CORE, SDL_GL_CONTEXT_MAJOR_VERSION => 3, SDL_GL_CONTEXT_MINOR_VERSION => 2]
            : [SDL_GL_CONTEXT_PROFILE_MASK => SDL_GL_CONTEXT_PROFILE_ES, SDL_GL_CONTEXT_MAJOR_VERSION => 3, SDL_GL_CONTEXT_MINOR_VERSION => 0];

        foreach ($attributes as $attribute => $value) {
            SDL_GL_SetAttribute($attribute, $value) || throw SDL3Exception::failed('SDL_GL_SetAttribute');
        }
    }

    public function flags(): int
    {
        return SDL_WINDOW_OPENGL;
    }

    /** @throws SDL3Exception When SDL cannot make the context or make it current. */
    public function attach(SDL_Window $window): void
    {
        $this->window = $window;
        $this->context = SDL_GL_CreateContext($window) ?? throw SDL3Exception::failed('SDL_GL_CreateContext');
        SDL_GL_MakeCurrent($window, $this->context) || throw SDL3Exception::failed('SDL_GL_MakeCurrent');
    }

    public function formats(): array
    {
        return [];
    }

    /** @throws SDL3Exception Always: this kind lends its place and shows no memory. */
    public function show(PixelMemory $memory, array $rects): void
    {
        throw SDL3Exception::showsNoMemory('opengl');
    }

    /** @return list<class-string> */
    public function lends(): array
    {
        return [self::cocoa() ? CGLContextObj::class : EGLContext::class];
    }

    /** @throws SDL3Exception When the window's context cannot be made current. */
    public function lend(string $form): object
    {
        if (is_null($this->context) || $form !== $this->lends()[0]) {
            throw EngineException::notLent($form, is_null($this->context) ? [] : $this->lends());
        }

        SDL_GL_MakeCurrent($this->window, $this->context) || throw SDL3Exception::failed('SDL_GL_MakeCurrent');
        $current = (self::cocoa() ? CGLGetCurrentContext() : eglGetCurrentContext()) ?? throw SDL3Exception::contextNotCurrent();

        return $this->lent ??= $current;
    }

    /** SDL keeps the context's drawable at the window's size. */
    public function resized(): void {}

    /** The context goes before the window. */
    public function release(): void
    {
        if (is_null($this->context)) {
            return;
        }

        SDL_GL_MakeCurrent($this->window, null);
        SDL_GL_DestroyContext($this->context);
        $this->lent = null;
        $this->context = null;
        $this->window = null;
    }

    private static function cocoa(): bool
    {
        return SDL_GetCurrentVideoDriver() === 'cocoa';
    }
}
