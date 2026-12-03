<?php

declare(strict_types=1);

use Surface\Windows\Windows;
use Surface\NutsAndBolts\FormatSpec;
use Jovian\Rendering\SDL3\SDL3Stager;
use Jovian\Rendering\SDL3\SDL3Window;
use Surface\Contracts\Windows\StagedWindow;
use Surface\Contracts\Windows\WindowException;

/*
| The 'sdl3' stager and its windows, through topside's Windows facade. Every value a test compares is read back from
| SDL or from the window itself; a window is opened hidden.
*/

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
