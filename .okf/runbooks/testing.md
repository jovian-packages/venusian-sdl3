---
type: Runbook
title: Testing
description: What the suite checks, and how one test file is run.
resource: tests/
tags: [sdl3, pest]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-03T04:44:20Z }
sources:
  - id: tests
    resource: tests/
    title: tests/
---

# Steps

* Tests check what SDL's own calls read back. Nothing depends on the machine's screens, and no window is shown.
* `tests/Pest.php` gives every test a framework core with topside and this package registered, `sdl3` named in `windows.default` and `gpu.default`.
* The GPU tests (`tests/Gpu/`) draw on the card, open no window and present nothing. A machine whose SDL makes no GPU device skips them. Pixels are read at chosen points by copying one pixel of `read()`'s memory into memory ext-posi holds and reading it there; what a test hands over is written by ext-posi and freed after the test, and a test that needs it is skipped, naming it, where it is not loaded. Their shaders are `tests/Shaders/suite.metal`.
* The suite's composer resolves topside and the framework through `venusian/topside` and `venusian/framework` in `require-dev`. In a workbench beside the local trees, `venusian/topside` and `venusian/framework` come in as path repositories.
* A change is checked by the one test file it touches: `zhp -d pcov.enabled=0 -d memory_limit=128M vendor/bin/pest tests/<File>.php`. On Linux, the display the session runs on is set (`DISPLAY`, or `WAYLAND_DISPLAY` and `XDG_RUNTIME_DIR`).
* `deprecated3-tests/` holds the earlier engine's tests. They are not run.
