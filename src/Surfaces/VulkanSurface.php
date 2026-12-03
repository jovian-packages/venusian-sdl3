<?php

namespace Jovian\Rendering\SDL3\Surfaces;

use SDL_Window;
use SDL_MetalView;
use VkMetalSurfaceCreateInfoEXT;
use VkXlibSurfaceCreateInfoKHR;
use VkWaylandSurfaceCreateInfoKHR;
use Surface\Engines\PixelMemory;
use Jovian\Rendering\SDL3\SDL3Exception;
use Surface\Contracts\Engines\EngineException;
use Jovian\Rendering\SDL3\Contracts\SDL3Surface;

/**
 * The 'vulkan' kind: the window is made with SDL_WINDOW_VULKAN, and its place is lent to the vulkan GPU driver as the
 * surface create-info of the window system SDL runs on: on macOS a VkMetalSurfaceCreateInfoEXT of the layer of a view
 * SDL_Metal_CreateView() gives the window, which SDL keeps sized; on Linux a VkXlibSurfaceCreateInfoKHR or a
 * VkWaylandSurfaceCreateInfoKHR of the window's own handles, read from its properties. The driver makes the surface from
 * it; the kind makes nothing of Vulkan's own. It shows no memory. Needs ext-vulkan.
 */
class VulkanSurface implements SDL3Surface
{
    private ?SDL_Window $window = null;

    private ?SDL_MetalView $view = null;

    /** The surface create-info, once the place has been lent. */
    private ?object $place = null;

    public function flags(): int
    {
        return SDL_WINDOW_VULKAN;
    }

    public function attach(SDL_Window $window): void
    {
        $this->window = $window;
    }

    public function formats(): array
    {
        return [];
    }

    /** @throws SDL3Exception Always: this kind lends its place and shows no memory. */
    public function show(PixelMemory $memory, array $rects): void
    {
        throw SDL3Exception::showsNoMemory('vulkan');
    }

    /** @return list<class-string> */
    public function lends(): array
    {
        return match (SDL_GetCurrentVideoDriver()) {
            'cocoa' => [VkMetalSurfaceCreateInfoEXT::class],
            'x11' => [VkXlibSurfaceCreateInfoKHR::class],
            'wayland' => [VkWaylandSurfaceCreateInfoKHR::class],
            default => [],
        };
    }

    /** @throws SDL3Exception When SDL gives no view, layer or window handle. */
    public function lend(string $form): object
    {
        if (is_null($this->window) || ! in_array($form, $this->lends(), true)) {
            throw EngineException::notLent($form, is_null($this->window) ? [] : $this->lends());
        }

        return $this->place ??= match (SDL_GetCurrentVideoDriver()) {
            'cocoa' => $this->metalInfo(),
            'x11' => $this->xlibInfo(),
            'wayland' => $this->waylandInfo(),
        };
    }

    /** SDL keeps a metal view's layer at the window's size, and a create-info of handles has no size. */
    public function resized(): void {}

    /** The view goes before the window, as SDL_Metal_DestroyView asks. */
    public function release(): void
    {
        $this->place = null;
        if (! is_null($this->view)) {
            SDL_Metal_DestroyView($this->view);
            $this->view = null;
        }
        $this->window = null;
    }

    /** @throws SDL3Exception When SDL cannot make the view or give its layer. */
    private function metalInfo(): VkMetalSurfaceCreateInfoEXT
    {
        $this->view ??= SDL_Metal_CreateView($this->window) ?? throw SDL3Exception::failed('SDL_Metal_CreateView');

        $info = new VkMetalSurfaceCreateInfoEXT();
        $info->pLayer = SDL_Metal_GetLayer($this->view) ?: throw SDL3Exception::failed('SDL_Metal_GetLayer');

        return $info;
    }

    private function xlibInfo(): VkXlibSurfaceCreateInfoKHR
    {
        $properties = SDL_GetWindowProperties($this->window) ?: throw SDL3Exception::failed('SDL_GetWindowProperties');

        $info = new VkXlibSurfaceCreateInfoKHR();
        $info->dpy = SDL_GetPointerProperty($properties, SDL_PROP_WINDOW_X11_DISPLAY_POINTER, null)
            ?? throw SDL3Exception::handleMissing(SDL_PROP_WINDOW_X11_DISPLAY_POINTER);
        $info->window = SDL_GetNumberProperty($properties, SDL_PROP_WINDOW_X11_WINDOW_NUMBER, 0)
            ?: throw SDL3Exception::handleMissing(SDL_PROP_WINDOW_X11_WINDOW_NUMBER);

        return $info;
    }

    private function waylandInfo(): VkWaylandSurfaceCreateInfoKHR
    {
        $properties = SDL_GetWindowProperties($this->window) ?: throw SDL3Exception::failed('SDL_GetWindowProperties');

        $info = new VkWaylandSurfaceCreateInfoKHR();
        $info->display = SDL_GetPointerProperty($properties, SDL_PROP_WINDOW_WAYLAND_DISPLAY_POINTER, null)
            ?? throw SDL3Exception::handleMissing(SDL_PROP_WINDOW_WAYLAND_DISPLAY_POINTER);
        $info->surface = SDL_GetPointerProperty($properties, SDL_PROP_WINDOW_WAYLAND_SURFACE_POINTER, null)
            ?? throw SDL3Exception::handleMissing(SDL_PROP_WINDOW_WAYLAND_SURFACE_POINTER);

        return $info;
    }
}
