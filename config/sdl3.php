<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Surface
    |--------------------------------------------------------------------------
    |
    | The kind of surface a window is made with, fixed when the window is
    | created: 'surface' (SDL's window surface) shows an engine's frame from
    | memory; 'metal' lends a CAMetalLayer to the metal GPU driver and needs
    | ext-metal; 'sdl3' lends the SDL_Window to the sdl3 GPU driver, or shows
    | frames from memory as 'surface' does, one or the other for a window;
    | 'opengl' lends SDL's OpenGL context to the opengl GPU driver and needs
    | ext-opengl; 'vulkan' lends the window's surface create-info to the vulkan
    | GPU driver and needs ext-vulkan.
    |
    */

    'surface' => env('SDL3_SURFACE', 'surface'),

];
