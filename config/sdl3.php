<?php

return [

    'backend' => [

        /*
        |--------------------------------------------------------------------------
        | Frames
        |--------------------------------------------------------------------------
        |
        | The pixel format: "bgra" (SDL_PIXELFORMAT_BGRA32) or "rgba"
        | (SDL_PIXELFORMAT_RGBA32).
        |
        */

        'frames' => [
            'channel_order' => 'bgra',
        ],

        /*
        |--------------------------------------------------------------------------
        | Drawing
        |--------------------------------------------------------------------------
        |
        | The blend mode of the geometry: "blend", "blend_premultiplied", "add",
        | "add_premultiplied", "mod", "mul" or "none". "blend" is SDL's own
        | default.
        |
        */

        'drawing' => [
            'blend_mode' => 'blend',
        ],

    ],

];
