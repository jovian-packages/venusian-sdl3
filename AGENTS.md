# AGENTS.md

1. Bindings are ext-sdl3's, 1:1. This package holds the stager and the GPU driver, never native calls of its own.
2. The kind of surface a window is made with comes from `config/sdl3.php`, and its one default is there.
3. Tests check what SDL's own calls and the package's read back. Nothing depends on the machine's screens, and no window suite is run.
4. No engine code here: a window shows a frame an engine made, it never draws one, and the GPU driver answers topside's GPU contracts with no shader or draw list of its own.
5. The GPU suite runs on the card and reads chosen pixels through ext-posi, the suite's alone. It opens no window and presents nothing.
6. Publish prep is part of done: README examples run, `.okf` validated.
