<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUSampler;
use Surface\Contracts\Gpu\Sampler;

/** An SDL GPU sampler. */
class SDL3Sampler implements Sampler
{
    public function __construct(
        public readonly SDL3Device $device,
        public readonly SDL_GPUSampler $sampler,
    ) {}

    public function release(): void
    {
        SDL_ReleaseGPUSampler($this->device->device, $this->sampler);
    }
}
