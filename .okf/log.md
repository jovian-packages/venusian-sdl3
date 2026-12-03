# Log

## 2026-12-03

* **Lending**: the **`opengl` kind**, `OpenGLSurface`, lends SDL's context (`CGLContextObj` on macOS, `EGLContext` on Linux), and the **`vulkan` kind**, `VulkanSurface`, lends the window's surface create-info (Metal on macOS, Xlib or Wayland on Linux); both lend only and show no memory. `SDL3Surface` is unchanged; the `opengl` kind alone is `PreparesSDL3` (the EGL hint on Linux, before video starts) and `HintsSDL3Window` (its context attributes). ext-opengl and ext-vulkan in `suggest`. `tests/SDL3StagerTest.php`: macOS 21 passed; Raspberry Pi 19 passed, the 2 metal cases skipped, SDL on X11 there. One-off probes handed each place to `Gpu::target()` with venusian-opengl 4c61762 and venusian-vulkan ece375a: a swap target on macOS, and on the Pi under X11 and under Wayland. [Stager](architecture/stager.md)

* **The `sdl3` kind**, `GpuSurface`: lends the `SDL_Window` to the sdl3 GPU driver, or shows frames from memory as the `surface` kind does; lending and showing exclude each other, each refused by name. The metal kind's `show()` refusal has its test. `tests/SDL3StagerTest.php` 13 passed on zhp with topside 166783b. A one-off probe handed the lent window to `Gpu::target()` and got an `SDL3SwapTarget`. [Stager](architecture/stager.md)

* **Lending**: `SDL3Surface` gains `lends()` and `lend()`, and `SDL3Window` answers topside's `readLends()` and `lendPlace()` from its kind; the `surface` kind lends nothing. The **`metal` kind**, `MetalSurface`: `SDL_WINDOW_METAL`, `SDL_Metal_CreateView()`, and the `CAMetalLayer` from `SDL_Metal_GetLayer()` lent to the metal GPU driver; SDL sizes the layer itself; no memory shown. ext-metal in `suggest`. `tests/SDL3StagerTest.php` 9 passed on zhp with topside 166783b. A one-off probe handed the lent layer to `Gpu::target()` with venusian-metal e94faf2 and got a `MetalSwapTarget`. [Stager](architecture/stager.md)

* **Copy pass**: `SDL3CopyPass::pixels()` packs the memory's rows into its transfer buffer with one `SDL_ConvertPixels`, the texture's own format on both sides (`SDL3Formats::pixels()`: `SDL_PIXELFORMAT_RGBA32` or `BGRA32`), the memory's stride as the source pitch and width × 4 as the destination's; no copy for each row. `upload()` keeps its one `SDL_memcpy`. `SDL3GpuDriver` also checks for `SDL_ConvertPixels`. `tests/Gpu/CopyTest.php` 5 passed on zhp with topside c436b06; with the memory copied as one block, the stride test fails. [GPU driver](architecture/gpu-driver.md)

* **Build**: the `sdl3` GPU driver on topside's GPU contracts, beside the stager: `SDL3GpuDriver`, registered by the existing provider with `Gpu::extend()`, `SDL3Device` and what it makes, the passes and `SDL3SwapTarget`. `composer.json` requires `venusian-surface/gpu`; ext-posi and `venusian/framework` are in `require-dev`, ext-posi in `suggest`. The suite draws on the card with `tests/Shaders/suite.metal` and reads pixels through ext-posi: `tests/Gpu/DeviceTest.php` 11, `CopyTest.php` 5, `DrawTest.php` 10 passed on zhp with topside c436b06; the stencil-by-face test fails with the front face clockwise. `read()` of a whole 1024 × 768 texture: 0.327 ms best, 0.357 ms median. [GPU driver](architecture/gpu-driver.md)

## 2026-12-02

* **Build**: the `sdl3` stager on topside's staged-window contracts, on Angel's scaffold (the earlier engine, drawer and stager in `deprecated3/`): `SDL3Stager`, `SDL3Window`, `SDL3SurfaceManager`, the `SDL3Surface` contract and the `surface` kind, `WindowSurface`; the provider registers `sdl3` with `Windows::extend()`; `config/sdl3.php` holds `surface`. `composer.json` requires ext-sdl3 and the split components used, `venusian/topside` in `require-dev`. [Stager](architecture/stager.md). Run by the [runbook](runbooks/testing.md): `tests/SDL3StagerTest.php`, 7 passed on Homebrew PHP 8.4 ZTS with ext-sdl3 0.11.2 and SDL 3.4.20; on the gaming PC (PHP 8.4.27 NTS, SDL 3.4.15, X11), 7 passed.

## 2026-11-19

* Logged two workarounds in `SDL3CPUDrawer`, not scheduled: the 1x1 white texture (ext-sdl3 does not bind `SDL_SetRenderDrawBlendMode`) and one PHP object per vertex (the packed route and `SDL_RenderGeometryRaw` are unused). [drawer-workarounds](architecture/drawer-workarounds.md)

## 2026-11-08

* G3 reuse (Surface drawing-path spec): the vertex buffer and its transfer buffer are kept across frames and written with cycle on (SDL keeps what a frame in flight reads), staging buffers are kept by size class, and source textures are pooled by format and size (8 a size, 24 sizes). Parity: all 63 Surface scenes pass on SDL_GPU's Metal backend and with `SDL_GPU_DRIVER=vulkan`; `Sdl3DeviceTest` draws six frames through the buffers and pool with a growth between. Data and Lists tabs at scale 2 (Metal backend): 41 and 19 ms CPU a frame, 42 and 23 before.

## 2026-11-07

* Glass (Surface drawing-path spec, G4): `Sdl3Device` is `DrawsGlass`. `GLASS_BACKDROP` ends the pass and runs the glass passes (`glass_paint` in `filter.metal`, `glass.frag.spv`: capture, down, up; integer texel reads, ext-fb's levels byte for byte) into pooled textures, one render pass each; the pyramid is kept across frames while Lowering says nothing under it changed. `GLASS` is mode 9 of the main fragment shader (MSL and SPIR-V; the fragment program now declares two samplers, the second the pane's sharp capture, and every draw binds both). Against Velvet+ext on a glass scene: max channel difference 11, 0.15 % of channels over 2, on both SDL_GPU backends (Metal with MSL, Vulkan with SPIR-V through `SDL_GPU_DRIVER=vulkan`); the kept pyramid draws the same. Glass tab, CPU time per frame: 4.6 ms at scale 1, 4.7 ms at scale 2.
* Filter passes FIELD (an image from the pixel position: a rounded box's windowed distance and direction, its inside mask, a ramp) and TABLE (a 256-entry lookup per straight channel), and a displacement whose map is an earlier pass's result (`params[5]`). Parity: the new scenes `layer fields`, `layer tables` and `layer displacement by a made map` pass on this engine (`venusian/surface/scripts/gpu-parity.php`). The SPIR-V (`filter.frag.spv`, rebuilt with glslangValidator -V -g) is not run on Linux yet; the Metal shading path is.

* Layers: the TARGET, BACKDROP, FILTER and LAYER_SOURCE operations. A layer target is a resolved RGBA8 texture, a multisampled one at four samples and a stencil, made on first use and kept until the target changes; a layer's drawing is a render pass of its own on it (cleared on entry; an enclosing target's pass is begun again with its colour loaded), and BACKDROP and FILTER write a target's texture with `SDL_BlitGPUTexture` between passes. A filter chain is Surface's `FilterPlan`: one render pass of `resources/shaders/filter.*` per plan pass (SPIR-V compiled with `glslangValidator -V -g`, SDL_GPU's set 2 samplers and set 3 uniform; MSL in `filter.metal`), over the region, into a texture of its own, four samplers (inputs, the pass's numbers as an RGBA8 texture of float32 bytes, a displacement map) and 64 bytes of uniforms. The 16 new parity tests pass on Homebrew PHP 8.4 (Mac, Metal): the layer, filter, backdrop, noise and displacement scenes are byte for byte Velvet's; the rounded-layer scene differs only at the rounded edge. The SPIR-V path is not run here (no Linux run yet). Layers on an HDR target throw.

## 2026-10-28

* **Version**: 0.11.0 with the Venusian 0.11 ecosystem: `dev-main` → `0.11.x-dev`, its extensions, `venusian-surface/*`, `venusian-voyager/*` and the jovian siblings at `^0.11.0`, PHP `~8.4.27||^8.5.12`, homepage `0.11.x`. No API change. 160 passed on Homebrew PHP 8.4 NTS and ZTS (one ZTS exclusive-fullscreen row is flaky and passes on rerun); 156 passed, 4 skipped on the Pi (8.4 ZTS).

## 2026-10-08

* SDL's pads are the `sdl3` pad source (`Sdl3PadSource`, `extendPads('sdl3', …)`), read with or without a session or video; pads carry SDL's serial as `hardwareId()` and set SDL's player index; the engine lists no pads and taps its session at `connect()` or throws. [input](architecture/input.md)

## 2026-10-08

* HumanInput's `sdl3` input engine: `Sdl3InputEngine`, `Sdl3Pads`, `ScancodeMap`, `JoystickMap`; the session shows events to taps; the provider registers the engine. Requires `venusian-surface/human-input`. [input](architecture/input.md)

## 2026-10-08

* Staged windows phase 6: show-pass presents, vsync, frames in flight, HDR, hidden windows, see [architecture](architecture/engine.md).

## 2026-10-08

* The `sdl3` stager: `Sdl3BridgeDriver`, `Sdl3Session`, `Sdl3StagedWindow`, `Sdl3Displays`; the provider registers it on the bridge. Requires `venusian-surface/bridge` and `windows`. [stager](architecture/stager.md)

## 2026-10-05

* venusian-sdl3 0.10.0: [engine](architecture/engine.md), [testing](runbooks/testing.md).
