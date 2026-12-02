---
type: Known Issue
title: SDL3CPUDrawer workarounds
description: Two workarounds in the software drawer, both from calls ext-sdl3 does not bind or the drawer does not use yet - a 1x1 white texture on all geometry, and one PHP object per vertex. Logged 2026-11-19, not scheduled.
resource: src/Drawers/SDL3CPUDrawer.php
tags: [sdl3, drawer, software-renderer, workaround, binding-gap]
status: draft
generated: { by: claude-fable/5.2, at: 2026-11-19T00:00:00Z }
sources:
  - id: drawer
    resource: src/Drawers/SDL3CPUDrawer.php
    title: SDL3CPUDrawer
  - id: target
    resource: src/Drawers/SDL3CPUTarget.php
    title: SDL3CPUTarget
  - id: stubs
    resource: php-io-extensions/sdl3/stubs
    title: ext-sdl3 stubs, read 2026-11-19
---

# SDL3CPUDrawer workarounds

The drawer uses SDL the way SDL documents: `SDL_CreateSurfaceFrom` over a frame's address and
`SDL_CreateSoftwareRenderer` on that surface, with no window. Two things inside it are workarounds. Neither
is scheduled; they are written down so they are not found again from scratch.

## 1. A 1x1 white texture on every piece of geometry

`SDL3CPUTarget` makes a 1x1 white texture and `SDL3CPUDrawer` passes it to every `SDL_RenderGeometry`
call.[^target][^drawer]

Why it is there: geometry drawn with no texture uses the renderer's draw blend mode, whose default writes the
colour as it is instead of blending. The call that sets it is `SDL_SetRenderDrawBlendMode`, and ext-sdl3 does
not bind it. A texture has a blend mode the drawer can set (`SDL_SetTextureBlendMode`), so the white texture
exists only to carry one.[^stubs]

Also unbound on 2026-11-19: `SDL_SetRenderDrawColor`, `SDL_RenderFillRect`.

To remove it: bind `SDL_SetRenderDrawBlendMode` in ext-sdl3, set it once on the renderer in `SDL3CPUTarget`,
pass no texture to the geometry calls, and drop the texture and its texel coordinate.

## 2. One PHP object per vertex

For a lowered `'triangles'` command the drawer builds an `SDL_Vertex`, an `SDL_FPoint` and shares one
`SDL_FColor` for each vertex, in PHP, every frame.[^drawer]

The drawer contract has a packed route for this: `Drawer::packing()` tells the recorder to write a lowered
shape's items laid out as the library's own struct array, so they reach the library without being read one by
one. This drawer inherits the default, `null`, and takes the items as lists.

`SDL_RenderGeometryRaw` is bound. It takes positions and colours as separate arrays by address with a stride
each, which is the shape a packed route feeds.[^stubs]

To remove it: answer `packing('triangles')` with the layout `SDL_RenderGeometryRaw` reads positions in, and
call it with the packed positions and one colour at stride 0.

Not measured: what the per-vertex objects cost at the demo's shape counts.

[^drawer]: `src/Drawers/SDL3CPUDrawer.php`
[^target]: `src/Drawers/SDL3CPUTarget.php`
[^stubs]: ext-sdl3 stubs, read 2026-11-19
