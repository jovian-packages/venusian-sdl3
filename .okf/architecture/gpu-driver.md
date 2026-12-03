---
type: Module
title: GPU driver
description: The 'sdl3' GPU driver on topside's GPU contracts - SDL3GpuDriver, SDL3Device and what it makes, the passes, the swap target over an SDL window, the slot spelling, the formats, the suite's shaders, and what was measured.
resource: src/Gpu/
tags: [sdl3, gpu]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-03T05:21:20Z }
sources:
  - id: driver
    resource: src/Gpu/SDL3GpuDriver.php
    title: SDL3GpuDriver
  - id: device
    resource: src/Gpu/SDL3Device.php
    title: SDL3Device
  - id: copy
    resource: src/Gpu/SDL3CopyPass.php
    title: SDL3CopyPass
  - id: header
    resource: SDL_gpu.h
    title: SDL's GPU header, the notes on SDL_CreateGPUShader
---

# The pieces

| Piece | What it is |
|---|---|
| `SDL3GpuDriver` | registered as `sdl3` with `Gpu::extend()` from `VenusianSdl3ServiceProvider`, beside the stager; checks ext-sdl3's GPU calls, `SDL_BindGPUVertexSamplers`, `SDL_memcpy` and `SDL_ConvertPixels` when it is made; starts SDL's video (SDL makes no GPU device without it; SDL counts each start, the stager's too) and makes one device for the process; takes `SDL_Window`[^driver] |
| `SDL3Device` | the SDL GPU device; makes `SDL3Texture`, `SDL3Buffer`, `SDL3Sampler`, `SDL3Shader` and `SDL3Pipeline`, each released with SDL's own call; `commands()`; `read()`[^device] |
| `SDL3Commands` | one SDL command buffer; `submit()` submits it with a fence and waits |
| `SDL3RenderPass` | one render pass; uniform values are pushed on its command buffer |
| `SDL3CopyPass` | one copy pass, through upload transfer buffers of its own[^copy] |
| `SDL3SwapTarget` | an `SDL_Window` the device claimed |
| `SDL3Download` | a download transfer buffer, mapped while it lives: the owner of the memory `read()` answers |
| `SDL3Formats` | each case of topside's GPU enums as SDL names it |

# The device

* **Languages:** what `SDL_GetGPUShaderFormats()` answers, named `msl` and `spirv`.
* **Formats:** `RGBA8` is `R8G8B8A8_UNORM`, `BGRA8` is `B8G8R8A8_UNORM`, and `DEPTH_STENCIL` is the packed format the device takes, `D24_UNORM_S8_UINT` when `SDL_GPUTextureSupportsFormat()` says so, else `D32_FLOAT_S8_UINT`. `renders()` asks `SDL_GPUTextureSupportsFormat()`.
* **`samples()`** is the largest of 8, 4, 2 and 1 that `SDL_GPUTextureSupportsSampleCount()` takes for the format. A texture asking more is refused by name, since SDL would make it with fewer and say nothing.
* **`reads()`**: a download keeps a texture's bytes, so a color texture is read in its own byte order.
* **Compute:** answered true; ext-sdl3 binds compute pipelines, and SDL has no feature query.
* **A shader** is `SDL_CreateGPUShader()` with the source in the first language it takes, its entry point, and its counts of samplers and uniform buffers. A refusal is `GpuException::shaderRefused()` with `SDL_GetError()`.
* **A pipeline** is made in `pipeline()`: its vertex input, its primitive, fill and no culling, the front face counter-clockwise, its sample count, its color target with blend or none and its write mask, and with a `StencilSpec` the device's depth-stencil format and the stencil on both faces. A refusal is `GpuException::pipelineRefused()` with `SDL_GetError()`.
* **`read()`** downloads the texture into a download transfer buffer, rows of width × 4 bytes, top row first, waits for the card, and answers its mapped address as a `PixelMemory` owned by `SDL3Download`. A multisampled texture is not read.
* **Another device's handles are refused** with `GpuException::anotherDevice()` wherever the driver takes one.

# Slots and orientation

SDL's orientation is topside's: +Y of clip space is up, a target's first row is its top, and the texture coordinate (0, 0) is the first texel of the first row. The front face is counter-clockwise as seen on the target with its first row at the top; there is no culling.

| What a shader binds | In `msl` | In `spirv` |
|---|---|---|
| texture slot n, with its sampler | `[[texture(n)]]` and `[[sampler(n)]]` | set 0 (vertex) or 2 (fragment), binding n |
| uniform-block slot n | `[[buffer(n)]]` | set 1 (vertex) or 3 (fragment), binding n |
| vertex buffer n | `[[buffer(14 + n)]]` | its vertex input |

This is SDL's own spelling, from its header's notes on `SDL_CreateGPUShader`.[^header]

# The passes

* **A render pass** sets the color target, its load and clear, store or resolve; a stencil target's stencil loads as asked and is stored, and its depth half loads and stores as don't-care. `pipeline()` refuses a pipeline for a pass of another color format, sample count or stencil, by `GpuException::pipelineNotForPass()`. A scissor is cut to the target. A stencil reference is 0 to 255.
* **A copy pass**: `upload()` copies the caller's bytes into a transfer buffer of its own with `SDL_memcpy` and uploads it into the buffer at the offset. `pixels()` packs the memory's rows into a transfer buffer of its own, width × 4 bytes each, with one `SDL_ConvertPixels` in the texture's own format on both sides (`SDL_PIXELFORMAT_RGBA32` or `BGRA32`), which reads the memory's stride, and uploads it with `pixels_per_row` the width. SDL's Metal backend reads an upload's rows at the destination's width and ignores `pixels_per_row` (`src/gpu/metal/SDL_gpu_metal.m`, `METAL_UploadToTexture`, `sourceBytesPerRow` from `destination->w`).

# The swap target

`Gpu::target($window)` claims the window for the device and answers one `SDL3SwapTarget` for each window while it lives, kept by its native handle, weakly. `format()` is the swapchain's. `present()` refuses a texture of another device or format; acquires the swapchain image, and when SDL gives none submits the empty batch and answers false; otherwise copies what fits of the texture into it, from the first row's first texel, and submits. No suite presents.

# Shaders

| File | Language | Belongs to | Compiled |
|---|---|---|---|
| `tests/Shaders/suite.metal` | Metal's shading language (`msl`) | the GPU test suite | from its text, by SDL, when each shader is made |

Its functions: `placed`, `covering`, `solid`, `sampled`.

# Measured

`read()` of a whole 1024 × 768 `RGBA8` texture on this Mac: best 0.327 ms, median 0.357 ms of 20, zhp with pcov off.

[^driver]: src/Gpu/SDL3GpuDriver.php
[^device]: src/Gpu/SDL3Device.php
[^copy]: src/Gpu/SDL3CopyPass.php
[^header]: SDL_gpu.h, the notes on SDL_CreateGPUShader
