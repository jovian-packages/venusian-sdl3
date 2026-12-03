<?php

namespace Jovian\Rendering\SDL3;

use SDL_Event;
use Surface\Contracts\Windows\Stager;
use Jovian\Rendering\SDL3\Contracts\HintsSDL3Window;
use Jovian\Rendering\SDL3\Surfaces\SDL3SurfaceManager;

/**
 * The 'sdl3' stager. SDL's video is started once, at the first window, after the kinds that need something of SDL before
 * it set it, on the thread that opens the window, and stays there. A window is opened hidden, resizable and at the
 * display's pixel density, with the kind of surface sdl3.surface names: a kind that hints sets what SDL reads as it makes
 * the window, SDL makes it with the kind's flags, and the kind is handed it. pump() drains SDL's event queue and hands each window its own events: a close request closes
 * it where the event is read; a change of size, pixel size or display scale tells it. SDL_EVENT_QUIT, which SDL sends
 * when the last window asks to close, from the macOS Quit item or on SIGINT, closes every open window. Events of other
 * subsystems are left alone.
 */
class SDL3Stager implements Stager
{
    /** @var array<int, SDL3Window> the open windows, by the id SDL's events carry */
    private array $windows = [];

    private ?SDL_Event $event = null;

    public function __construct(
        private readonly SDL3SurfaceManager $surfaces,
    ) {}

    /**
     * @throws SDL3Exception When SDL's video cannot start, or SDL cannot make the window.
     */
    public function open(string $title, int $width, int $height): SDL3Window
    {
        $surface = $this->surfaces->surface();
        $this->start();

        if ($surface instanceof HintsSDL3Window) {
            $surface->hint();
        }
        $flags = SDL_WINDOW_HIDDEN | SDL_WINDOW_RESIZABLE | SDL_WINDOW_HIGH_PIXEL_DENSITY | $surface->flags();
        $native = SDL_CreateWindow($title, $width, $height, $flags) ?? throw SDL3Exception::failed('SDL_CreateWindow');
        $surface->attach($native);

        $window = new SDL3Window($native, $surface, $title);
        $this->windows[$window->id()] = $window;

        return $window;
    }

    public function pump(): void
    {
        if (is_null($this->event)) {
            return;
        }

        while (SDL_PollEvent($this->event)) {
            $this->handle($this->event);
        }

        $this->windows = array_filter($this->windows, static fn (SDL3Window $window): bool => $window->isOpen());
    }

    private function handle(SDL_Event $event): void
    {
        if ($event->type === SDL_EVENT_QUIT) {
            foreach ($this->windows as $window) {
                $window->close();
            }

            return;
        }

        $window = $this->windows[$event->window->windowID] ?? null;
        if (is_null($window) || ! $window->isOpen()) {
            return;
        }

        match ($event->type) {
            SDL_EVENT_WINDOW_CLOSE_REQUESTED => $window->close(),
            SDL_EVENT_WINDOW_RESIZED, SDL_EVENT_WINDOW_PIXEL_SIZE_CHANGED, SDL_EVENT_WINDOW_DISPLAY_SCALE_CHANGED => $window->resized(),
            default => null,
        };
    }

    /** @throws SDL3Exception When SDL's video cannot start. */
    private function start(): void
    {
        if (! is_null($this->event)) {
            return;
        }

        $this->surfaces->prepare();
        if ((SDL_WasInit(SDL_INIT_VIDEO) & SDL_INIT_VIDEO) === 0) {
            SDL_Init(SDL_INIT_VIDEO) || throw SDL3Exception::failed('SDL_Init');
        }
        $this->event = new SDL_Event();
    }
}
