---
okf_version: "0.2"
---

# jovian/venusian-sdl3

* [Stager](architecture/stager.md) - the 'sdl3' stager on topside's staged-window contracts: SDL3Stager, SDL3Window, the surface manager and SDL3Surface, the surface kind and how it shows a frame, the events it hands each window, the provider and config.

* [GPU driver](architecture/gpu-driver.md) - the 'sdl3' GPU driver on topside's GPU contracts: SDL3GpuDriver, SDL3Device and what it makes, the passes, the swap target over an SDL window, the slot spelling, the formats, the suite's shaders, and what was measured.

# Runbooks

* [Testing](runbooks/testing.md) - what SDL's own calls read back; one test file at a time; no window shown.

# Deprecated

* [Input](architecture/input.md) - Sdl3InputEngine taps the session, copies events, applies on poll; Sdl3PadSource polls SDL gamepads and joysticks with their events off, window or not.
* [Engine](architecture/engine.md) - Sdl3Device: textures, the render pass, five pipelines, the Paint block, fences, restore pass, present, release.
* [SDL3CPUDrawer workarounds](architecture/drawer-workarounds.md) - the 1x1 white texture standing in for an unbound draw blend mode, and one PHP object per vertex where the packed route would do; logged, not scheduled.
