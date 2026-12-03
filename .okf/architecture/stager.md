---
type: Module
title: Stager
description: The 'sdl3' stager on topside's staged-window contracts - SDL3Stager, SDL3Window, the package's surface manager and SDL3Surface contract, the surface kind and how it shows a frame, the provider and config/sdl3.php.
resource: src/SDL3Stager.php
tags: [sdl3, staged-windows]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-03T07:34:21Z }
sources:
  - id: provider
    resource: src/Providers/VenusianSdl3ServiceProvider.php
    title: VenusianSdl3ServiceProvider
  - id: config
    resource: config/sdl3.php
    title: config/sdl3.php
  - id: stager
    resource: src/SDL3Stager.php
    title: SDL3Stager
  - id: window
    resource: src/SDL3Window.php
    title: SDL3Window
  - id: surfaces
    resource: src/Surfaces/
    title: SDL3SurfaceManager and WindowSurface
  - id: contract
    resource: src/Contracts/SDL3Surface.php
    title: SDL3Surface
  - id: exception
    resource: src/SDL3Exception.php
    title: SDL3Exception
---

# What is there

The package is the `sdl3` stager for topside's staged windows (`Surface\Contracts\Windows`), in the namespace `Jovian\Rendering\SDL3`.

| Piece | What it is |
|---|---|
| `VenusianSdl3ServiceProvider` | registers `SDL3SurfaceManager` as `sdl3.surfaces`; merges `config/sdl3.php` as `sdl3` and publishes it under `sdl3-config`; registers `sdl3` with `Windows::extend()`[^provider] |
| `SDL3Stager` | starts SDL's video once, at the first window, unless `SDL_WasInit()` says it is up, after the kinds that are `PreparesSDL3` set what SDL reads as video starts; video stays on that thread. A kind that is `HintsSDL3Window` sets what SDL reads as it makes the window. `open()` makes a window with `SDL_WINDOW_HIDDEN`, `SDL_WINDOW_RESIZABLE` and `SDL_WINDOW_HIGH_PIXEL_DENSITY` and the kind's flags, and hands it to the kind. `pump()` drains `SDL_PollEvent()`[^stager] |
| `SDL3Window` | extends topside's `StagedWindow`: size from `SDL_GetWindowSize()`, pixel size from `SDL_GetWindowSizeInPixels()`, scale from `SDL_GetWindowPixelDensity()`, the ratio of the two, so pixel size is size times scale on every platform (`SDL_GetWindowDisplayScale()` also folds in the display's content scale). Title, resize, show, hide and close by SDL's own calls; closed once[^window] |
| `SDL3SurfaceManager`, `SDL3Surface` | the package's own manager, a new surface for each window, and the contract of a kind: `flags()` for the window, `attach()`, `formats()`, `show(PixelMemory, array $rects)`, `lends()`, `lend(string $form)`, `resized()`, `release()`; and beside it two a kind has only when it needs them, `PreparesSDL3` and `HintsSDL3Window`[^contract] |

A window opens hidden; the application shows it with `show()`. `close()` lets go of the kind, destroys the window and calls `closed()`, which posts topside's `WindowClosed`; a second `close()` does nothing.

# Events

`pump()` hands each window the events whose window id is its own. `SDL_EVENT_WINDOW_CLOSE_REQUESTED` closes it where the event is read: SDL says nothing against destroying a window while its events are drained, only that the window may stay on screen until events are pumped again. `SDL_EVENT_WINDOW_RESIZED`, `SDL_EVENT_WINDOW_PIXEL_SIZE_CHANGED` and `SDL_EVENT_WINDOW_DISPLAY_SCALE_CHANGED` let the kind forget the window's surface and call `sizeChanged()`. `SDL_EVENT_QUIT`, which SDL sends when the last window asks to close, from the macOS Quit item and on SIGINT, closes every open window, so the application hears `WindowClosed` for each. Events of other subsystems are left alone.

# The surface kind

SDL's own way to show memory. For each frame: a surface over the frame's address with `SDL_CreateSurfaceFrom()` and its stride, blending off with `SDL_SetSurfaceBlendMode()`, one `SDL_BlitSurface()` for each changed rect to the surface from `SDL_GetWindowSurface()`, then `SDL_UpdateWindowSurfaceRects()` with those rects; the frame's surface is destroyed, as it owns nothing. SDL converts to the window surface's format itself. The window's surface is asked for again after a change of size. What a frame can come in is said in one place, `uploads()`: premultiplied BGRA as `SDL_PIXELFORMAT_BGRA32`, then premultiplied RGBA as `SDL_PIXELFORMAT_RGBA32`, SDL's names for those bytes in that order in memory.[^surfaces]

# The metal kind

The window is made with `SDL_WINDOW_METAL`; `SDL_Metal_CreateView()` gives it a `CAMetalLayer`-backed view, and the layer from `SDL_Metal_GetLayer()`, through `CAMetalLayer::fromPointer()`, is what it lends: `lends()` is `[CAMetalLayer::class]`, `lend()` answers the same layer while the window lives, and `formats()` is empty, as it shows no memory (`show()` throws `SDL3Exception::showsNoMemory()`). SDL keeps the layer's drawable size and contents scale itself: the view's early window event watch calls `updateDrawableSize` on `SDL_EVENT_WINDOW_PIXEL_SIZE_CHANGED`, at the backing size the window's `SDL_WINDOW_HIGH_PIXEL_DENSITY` gives ([SDL_cocoametalview.m at release-3.4.4](https://github.com/libsdl-org/SDL/blob/release-3.4.4/src/video/cocoa/SDL_cocoametalview.m#L35-L52), [updateDrawableSize](https://github.com/libsdl-org/SDL/blob/release-3.4.4/src/video/cocoa/SDL_cocoametalview.m#L113-L128)), so the kind sets neither. `release()` lets the layer go and calls `SDL_Metal_DestroyView()` before the window is destroyed. Without ext-metal the manager throws `SDL3Exception::metalMissing()`.[^surfaces]

# The sdl3 kind

`GpuSurface` lends the `SDL_Window` itself: `lends()` is `[SDL_Window::class]` and `lend()` answers the window while it lives. The sdl3 GPU driver claims it with `SDL_ClaimWindowForGPUDevice()`. It also shows frames from memory through a `surface` kind of its own. A claimed window has no window surface, so the two exclude each other from the first ask: once lent, `show()` throws `SDL3Exception::placeLent('sdl3')`; once asked to show a frame, `lend()` throws `SDL3Exception::framesShown('sdl3')`.[^surfaces]

Every SDL call that answers false, or no surface or window, throws `SDL3Exception::failed()` with the call's name and `SDL_GetError()`.[^exception]

# The opengl kind

It lends only: `formats()` is empty and `show()` throws `SDL3Exception::showsNoMemory()`. Before SDL's video starts, on Linux and with ext-opengl loaded, it sets `SDL_HINT_VIDEO_FORCE_EGL`, which X11 reads then; a process whose video something else started first keeps SDL's own choice on X11. Before the window is made it sets the context attributes: OpenGL 3.2 core on macOS, where every core profile is forward compatible, OpenGL ES 3.0 elsewhere. The window is made with `SDL_WINDOW_OPENGL`, and `attach()` makes its context with `SDL_GL_CreateContext()` and `SDL_GL_MakeCurrent()`. It lends a `CGLContextObj` on macOS and an `EGLContext` on Linux, of ext-opengl: each `lend()` makes the context current and answers the one object of it. SDL sizes the drawable with the window. `release()` makes no context current and destroys it before the window. Without ext-opengl the manager throws `SDL3Exception::extensionMissing()`.[^surfaces]

# The vulkan kind

It lends only: `formats()` is empty and `show()` throws `SDL3Exception::showsNoMemory()`. The window is made with `SDL_WINDOW_VULKAN`. What it lends is the surface create-info of the window system SDL runs on, of ext-vulkan, from which the vulkan GPU driver makes its own surface: on macOS `VkMetalSurfaceCreateInfoEXT` with the layer of a view `SDL_Metal_CreateView()` gives the window at the first lend, which SDL keeps sized; on X11 `VkXlibSurfaceCreateInfoKHR` and on Wayland `VkWaylandSurfaceCreateInfoKHR`, their handles from `SDL_GetWindowProperties()`. `lend()` answers the same create-info while the window lives. The kind makes nothing of Vulkan's own, and on macOS SDL finds the loader ext-vulkan links by itself. `release()` destroys the view before the window. Without ext-vulkan the manager throws `SDL3Exception::extensionMissing()`; a window SDL gives no handle for throws `SDL3Exception::handleMissing()`.[^surfaces]

# Earlier code

`deprecated/`, `deprecated2/`, `deprecated3/` and `deprecated3-tests/` hold the earlier engine, drawer and stager. None is autoloaded or run.

[^provider]: src/Providers/VenusianSdl3ServiceProvider.php
[^stager]: src/SDL3Stager.php
[^window]: src/SDL3Window.php
[^contract]: src/Contracts/SDL3Surface.php
[^surfaces]: src/Surfaces/
[^exception]: src/SDL3Exception.php
