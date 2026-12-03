<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUTexture;
use Surface\Contracts\Gpu\Texture;
use Surface\Contracts\Gpu\TextureFormat;

/** An SDL GPU texture, with the size, format and sample count it was made with: SDL has no call that answers them. */
class SDL3Texture implements Texture
{
    public function __construct(
        public readonly SDL3Device $device,
        public readonly SDL_GPUTexture $texture,
        protected readonly int $width,
        protected readonly int $height,
        protected readonly TextureFormat $format,
        public readonly int $samples,
        public readonly int $native,
    ) {}

    public function size(): array
    {
        return [$this->width, $this->height];
    }

    public function format(): TextureFormat
    {
        return $this->format;
    }

    public function release(): void
    {
        SDL_ReleaseGPUTexture($this->device->device, $this->texture);
    }
}
