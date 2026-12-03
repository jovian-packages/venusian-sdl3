<?php

declare(strict_types=1);

use Surface\Windows\Windows;
use Surface\NutsAndBolts\FormatSpec;
use Jovian\Rendering\SDL3\SDL3Stager;
use Jovian\Rendering\SDL3\SDL3Window;
use Surface\Contracts\Windows\StagedWindow;
use Surface\Contracts\Windows\WindowException;
use Surface\Contracts\Engines\EngineException;
use Surface\Engines\PixelMemory;
use Jovian\Rendering\SDL3\SDL3Exception;
use Jovian\Rendering\SDL3\Surfaces\MetalSurface;
use Jovian\Rendering\SDL3\Surfaces\GpuSurface;
use Jovian\Rendering\SDL3\Surfaces\OpenGLSurface;
use Jovian\Rendering\SDL3\Surfaces\VulkanSurface;
use Jovian\Rendering\SDL3\Surfaces\WindowSurface;
/*
| The 'sdl3' stager and its windows, through topside's Windows facade. Every value a test compares is read back from
| SDL or from the window itself; a window is opened hidden.
*/

describe('a metal window', function (): void {
    beforeEach(function (): void {
        if (! extension_loaded('metal')) {
            test()->markTestSkipped('needs ext-metal for the metal kind');
        }
        config(['sdl3.surface' => 'metal']);
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        if (isset($this->window)) {
            $this->window->close();
        }
    });

    it('lends its CAMetalLayer, the same one each time, and shows no memory', function (): void {
        $surface = $this->window->surface();
        $layer = $surface->lend(CAMetalLayer::class);

        expect($surface->lends())->toBe([CAMetalLayer::class])
            ->and($surface->formats())->toBe([])
            ->and($layer)->toBeInstanceOf(CAMetalLayer::class)
            ->and($layer->pointer())->not->toBe(0)
            ->and($surface->lend(CAMetalLayer::class))->toBe($layer);
    });

    it('refuses to show a frame from memory, as it lends its place', function (): void {
        $memory = new PixelMemory(1, 1, 1, 4, FormatSpec::bgra8Premultiplied(), new stdClass());

        expect(fn () => (new MetalSurface())->show($memory, [[0, 0, 1, 1]]))
            ->toThrow(SDL3Exception::class, "The 'metal' kind of surface shows no pixel memory: it lends its place.");
    });
});

describe('an sdl3 window', function (): void {
    beforeEach(function (): void {
        config(['sdl3.surface' => 'sdl3']);
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        $this->window->close();
    });

    it('lends the SDL_Window itself, the same one each time', function (): void {
        $surface = $this->window->surface();
        $lent = $surface->lend(SDL_Window::class);

        expect($surface->lends())->toBe([SDL_Window::class])
            ->and($lent)->toBe($this->window->native())
            ->and($surface->lend(SDL_Window::class))->toBe($lent);
    });
});

it('shows no frame once an sdl3 kind has lent the window', function (): void {
    $kind = new GpuSurface();
    config(['sdl3.surface' => 'surface']);
    $window = Windows::open('Orrery', 320, 240);
    $kind->attach($window->native());
    $kind->lend(SDL_Window::class);

    expect(fn () => $kind->show(new PixelMemory(1, 1, 1, 4, FormatSpec::bgra8Premultiplied(), new stdClass()), [[0, 0, 1, 1]]))
        ->toThrow(SDL3Exception::class, "The 'sdl3' kind of surface has lent this window's place, so it shows no frame on it.");

    $kind->release();
    $window->close();
});

it('lends the place no more once an sdl3 kind is asked to show a frame', function (): void {
    $shown = new class extends WindowSurface {
        public function show(PixelMemory $memory, array $rects): void {}
    };
    $kind = new GpuSurface($shown);
    config(['sdl3.surface' => 'surface']);
    $window = Windows::open('Orrery', 320, 240);
    $kind->attach($window->native());
    $kind->show(new PixelMemory(1, 1, 1, 4, FormatSpec::bgra8Premultiplied(), new stdClass()), [[0, 0, 1, 1]]);

    expect(fn () => $kind->lend(SDL_Window::class))
        ->toThrow(SDL3Exception::class, "The 'sdl3' kind of surface was asked to show a frame on this window, so it lends the place no more.");

    $kind->release();
    $window->close();
});

it('registers the sdl3 stager with topside\'s windows', function (): void {
    expect(Windows::stager('sdl3'))->toBeInstanceOf(SDL3Stager::class)
        ->and(Windows::stager())->toBe(Windows::stager('sdl3'));
});

describe('a surface window', function (): void {
    beforeEach(function (): void {
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        $this->window->close();
    });

    it('is a staged window, open and hidden, with the title and size it was opened with', function (): void {
        expect($this->window)->toBeInstanceOf(SDL3Window::class)
            ->and($this->window)->toBeInstanceOf(StagedWindow::class)
            ->and($this->window->isOpen())->toBeTrue()
            ->and(SDL_GetWindowFlags($this->window->native()) & SDL_WINDOW_HIDDEN)->toBe(SDL_WINDOW_HIDDEN)
            ->and(SDL_GetWindowTitle($this->window->native()))->toBe('Orrery')
            ->and($this->window->title())->toBe('Orrery')
            ->and($this->window->size())->toBe([320, 240]);
    });

    it('hands an engine its size in pixels, its size times its scale, and lends nothing', function (): void {
        $surface = $this->window->surface();
        [$width, $height] = $this->window->size();

        expect($surface->size())->toBe([(int) round($width * $surface->scale()), (int) round($height * $surface->scale())])
            ->and($surface->scale())->toBeGreaterThan(0.0)
            ->and($surface->lends())->toBe([]);
    });

    it('shows premultiplied BGRA, then premultiplied RGBA', function (): void {
        expect($this->window->surface()->formats())->toEqual([FormatSpec::bgra8Premultiplied(), FormatSpec::rgba8Premultiplied()]);
    });

    it('lends nothing, and refuses a place it does not lend', function (): void {
        expect($this->window->surface()->lends())->toBe([])
            ->and(fn () => $this->window->surface()->lend(SDL_Window::class))->toThrow(EngineException::class);
    });

    it('takes a new title and a new size', function (): void {
        $this->window->setTitle('Sky')->resize(400, 300);
        // A window system may answer a resize later than the request: the stager pumps until it has.
        $deadline = hrtime(true) + 1_000_000_000;
        while ($this->window->size() !== [400, 300] && hrtime(true) < $deadline) {
            Windows::stager()->pump();
        }

        expect($this->window->title())->toBe('Sky')
            ->and(SDL_GetWindowTitle($this->window->native()))->toBe('Sky')
            ->and($this->window->size())->toBe([400, 300]);
    });

    it('is open until the stager pumps after SDL is asked to close it, and closed after', function (): void {
        $event = new SDL_Event();
        $event->type = SDL_EVENT_WINDOW_CLOSE_REQUESTED;
        $event->window->type = SDL_EVENT_WINDOW_CLOSE_REQUESTED;
        $event->window->windowID = $this->window->id();
        SDL_PushEvent($event);

        expect($this->window->isOpen())->toBeTrue();

        Windows::stager()->pump();

        expect($this->window->isOpen())->toBeFalse()
            ->and($this->window->native())->toBeNull();
    });

    it('closes once: no longer open, no size, and nothing more asked of it', function (): void {
        $this->window->close();
        $this->window->close();

        expect($this->window->isOpen())->toBeFalse()
            ->and($this->window->native())->toBeNull()
            ->and($this->window->surface()->size())->toBe([0, 0])
            ->and(fn () => $this->window->show())->toThrow(WindowException::class, "The window 'Orrery' is closed.");
    });
});

describe('an opengl window', function (): void {
    beforeEach(function (): void {
        config(['sdl3.surface' => 'opengl']);
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        $this->window?->close();
    });

    it('is open and hidden, made for OpenGL, and shows no memory', function (): void {
        $surface = $this->window->surface();

        expect(SDL_GetWindowFlags($this->window->native()) & (SDL_WINDOW_HIDDEN | SDL_WINDOW_OPENGL))->toBe(SDL_WINDOW_HIDDEN | SDL_WINDOW_OPENGL)
            ->and($surface->formats())->toBe([]);
    });

    it('lends its context, a CGL context on macOS and an EGL context on Linux, the same one, made current at each lend', function (): void {
        $cocoa = SDL_GetCurrentVideoDriver() === 'cocoa';
        $form = $cocoa ? CGLContextObj::class : EGLContext::class;
        $current = fn (): ?object => $cocoa ? CGLGetCurrentContext() : eglGetCurrentContext();
        $surface = $this->window->surface();

        expect($surface->lends())->toBe([$form]);

        SDL_GL_MakeCurrent($this->window->native(), null);
        $context = $surface->lend($form);

        expect($context)->toBeInstanceOf($form)
            ->and($current()?->pointer())->toBe($context->pointer());

        SDL_GL_MakeCurrent($this->window->native(), null);

        expect($this->window->surface()->lend($form))->toBe($context)
            ->and($current()?->pointer())->toBe($context->pointer());
    });

    it('refuses to show a frame from memory, as it lends its place', function (): void {
        $memory = new PixelMemory(1, 1, 1, 4, FormatSpec::bgra8Premultiplied(), new stdClass());

        expect(fn () => (new OpenGLSurface())->show($memory, []))
            ->toThrow(SDL3Exception::class, SDL3Exception::showsNoMemory('opengl')->getMessage());
    });

    it('refuses a place it does not lend, and lends nothing once closed, by name', function (): void {
        $surface = $this->window->surface();

        expect(fn () => $surface->lend(SDL_Window::class))->toThrow(EngineException::class);

        $this->window->close();

        expect(fn () => $surface->lend($surface->lends()[0]))->toThrow(WindowException::class, "The window 'Orrery' is closed.");
    });
})->skip(! extension_loaded('opengl'), 'ext-opengl is not loaded');

describe('a vulkan window', function (): void {
    beforeEach(function (): void {
        config(['sdl3.surface' => 'vulkan']);
        $this->window = Windows::open('Orrery', 320, 240);
    });

    afterEach(function (): void {
        $this->window?->close();
    });

    it('is open and hidden, made for Vulkan, and shows no memory', function (): void {
        $surface = $this->window->surface();

        expect(SDL_GetWindowFlags($this->window->native()) & (SDL_WINDOW_HIDDEN | SDL_WINDOW_VULKAN))->toBe(SDL_WINDOW_HIDDEN | SDL_WINDOW_VULKAN)
            ->and($surface->formats())->toBe([]);
    });

    it('lends the surface create-info of its window system, the same one each time', function (): void {
        $surface = $this->window->surface();
        $driver = SDL_GetCurrentVideoDriver();
        $form = ['cocoa' => VkMetalSurfaceCreateInfoEXT::class, 'x11' => VkXlibSurfaceCreateInfoKHR::class, 'wayland' => VkWaylandSurfaceCreateInfoKHR::class][$driver];

        expect($surface->lends())->toBe([$form]);

        $place = $surface->lend($form);

        expect($place)->toBeInstanceOf($form)
            ->and($this->window->surface()->lend($form))->toBe($place);

        $properties = SDL_GetWindowProperties($this->window->native());
        match ($driver) {
            'cocoa' => expect($place->pLayer)->not->toBe(0),
            'x11' => expect([$place->dpy, $place->window])->toBe([SDL_GetPointerProperty($properties, SDL_PROP_WINDOW_X11_DISPLAY_POINTER, null), SDL_GetNumberProperty($properties, SDL_PROP_WINDOW_X11_WINDOW_NUMBER, 0)]),
            'wayland' => expect([$place->display, $place->surface])->toBe([SDL_GetPointerProperty($properties, SDL_PROP_WINDOW_WAYLAND_DISPLAY_POINTER, null), SDL_GetPointerProperty($properties, SDL_PROP_WINDOW_WAYLAND_SURFACE_POINTER, null)]),
        };
    });

    it('refuses to show a frame from memory, as it lends its place', function (): void {
        $memory = new PixelMemory(1, 1, 1, 4, FormatSpec::bgra8Premultiplied(), new stdClass());

        expect(fn () => (new VulkanSurface())->show($memory, []))
            ->toThrow(SDL3Exception::class, SDL3Exception::showsNoMemory('vulkan')->getMessage());
    });

    it('refuses a place it does not lend, and lends nothing once closed, by name', function (): void {
        $surface = $this->window->surface();

        expect(fn () => $surface->lend(SDL_Window::class))->toThrow(EngineException::class);

        $this->window->close();

        expect(fn () => $surface->lend($surface->lends()[0]))->toThrow(WindowException::class, "The window 'Orrery' is closed.");
    });
})->skip(! extension_loaded('vulkan'), 'ext-vulkan is not loaded');
