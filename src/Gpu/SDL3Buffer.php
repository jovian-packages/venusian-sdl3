<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUBuffer;
use Surface\Contracts\Gpu\Buffer;

/** An SDL GPU buffer, with the length it was made with. */
class SDL3Buffer implements Buffer
{
    public function __construct(
        public readonly SDL3Device $device,
        public readonly SDL_GPUBuffer $buffer,
        protected readonly int $length,
    ) {}

    public function length(): int
    {
        return $this->length;
    }

    public function release(): void
    {
        SDL_ReleaseGPUBuffer($this->device->device, $this->buffer);
    }
}
