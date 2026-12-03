<?php

namespace Jovian\Rendering\SDL3\Gpu;

use Surface\Gpu\PipelineSpec;
use SDL_GPUGraphicsPipeline;
use Surface\Contracts\Gpu\Pipeline;

/** An SDL GPU graphics pipeline and the spec it was made for. */
class SDL3Pipeline implements Pipeline
{
    public function __construct(
        public readonly SDL3Device $device,
        public readonly SDL_GPUGraphicsPipeline $pipeline,
        public readonly PipelineSpec $spec,
    ) {}

    public function release(): void
    {
        SDL_ReleaseGPUGraphicsPipeline($this->device->device, $this->pipeline);
    }
}
