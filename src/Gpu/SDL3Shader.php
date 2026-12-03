<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUShader;
use Surface\Contracts\Gpu\Shader;

/** An SDL GPU shader. */
class SDL3Shader implements Shader
{
    public function __construct(
        public readonly SDL3Device $device,
        public readonly SDL_GPUShader $shader,
    ) {}

    public function release(): void
    {
        SDL_ReleaseGPUShader($this->device->device, $this->shader);
    }
}
