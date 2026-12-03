<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUTransferBuffer;

/** A download transfer buffer, mapped for as long as this object lives: the owner of the PixelMemory read() answers. */
class SDL3Download
{
    public function __construct(
        protected readonly SDL3Device $device,
        protected readonly SDL_GPUTransferBuffer $buffer,
    ) {}

    public function __destruct()
    {
        SDL_UnmapGPUTransferBuffer($this->device->device, $this->buffer);
        SDL_ReleaseGPUTransferBuffer($this->device->device, $this->buffer);
    }
}
