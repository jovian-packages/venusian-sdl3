<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUCopyPass;
use SDL_GPUBufferRegion;
use SDL_GPUTextureRegion;
use SDL_GPUTransferBuffer;
use SDL_GPUTextureTransferInfo;
use SDL_GPUTransferBufferLocation;
use SDL_GPUTransferBufferCreateInfo;
use Surface\Engines\PixelMemory;
use Surface\Contracts\Gpu\Buffer;
use Surface\Contracts\Gpu\Texture;
use Surface\Contracts\Gpu\CopyPass;
use Surface\Contracts\Gpu\GpuException;
use Surface\Contracts\Gpu\TextureFormat;

/**
 * An SDL copy pass. Each copy maps an upload transfer buffer of the driver's own, copies the caller's bytes into it
 * (SDL_memcpy for bytes, SDL_ConvertPixels for pixel rows), unmaps it, uploads from it and releases it; SDL frees it
 * once the batch is done with it.
 */
class SDL3CopyPass implements CopyPass
{
    public function __construct(
        protected readonly SDL3Device $device,
        protected readonly SDL_GPUCopyPass $pass,
    ) {}

    public function upload(int $address, int $length, Buffer $into, int $offset = 0): void
    {
        if ($length % 4 !== 0 || $offset % 4 !== 0) {
            throw GpuException::uploadNotInFours($length, $offset);
        }
        $this->device->mine($into);
        /** @var SDL3Buffer $into */
        $source = new SDL_GPUTransferBufferLocation();
        $source->transfer_buffer = $this->staging($address, $length);
        $region = new SDL_GPUBufferRegion();
        $region->buffer = $into->buffer;
        $region->offset = $offset;
        $region->size = $length;
        SDL_UploadToGPUBuffer($this->pass, $source, $region, false);
        SDL_ReleaseGPUTransferBuffer($this->device->device, $source->transfer_buffer);
    }

    public function pixels(PixelMemory $from, Texture $into, int $x = 0, int $y = 0): void
    {
        if ($from->stride % 4 !== 0) {
            throw GpuException::strideNotInPixels($from->stride);
        }
        $this->device->mine($into);
        /** @var SDL3Texture $into */
        if (! $this->device->reads($into->format(), $from->format)) {
            throw GpuException::pixelsNotInOrder($from->format, $into->format());
        }
        [$width, $height] = $into->size();
        if ($x < 0 || $y < 0 || $x + $from->width > $width || $y + $from->height > $height) {
            throw GpuException::pixelsDoNotFit($from->width, $from->height, $x, $y, $width, $height);
        }
        $source = new SDL_GPUTextureTransferInfo();
        $source->transfer_buffer = $this->rows($from, $into->format());
        $source->pixels_per_row = $from->width;
        $source->rows_per_layer = $from->height;
        $region = new SDL_GPUTextureRegion();
        $region->texture = $into->texture;
        $region->x = $x;
        $region->y = $y;
        $region->w = $from->width;
        $region->h = $from->height;
        $region->d = 1;
        SDL_UploadToGPUTexture($this->pass, $source, $region, false);
        SDL_ReleaseGPUTransferBuffer($this->device->device, $source->transfer_buffer);
    }

    public function end(): void
    {
        SDL_EndGPUCopyPass($this->pass);
    }

    /** An upload transfer buffer holding the $length bytes at $address, unmapped. */
    protected function staging(int $address, int $length): SDL_GPUTransferBuffer
    {
        [$staging, $mapped] = $this->mapped($length);
        SDL_memcpy($mapped, $address, $length);
        SDL_UnmapGPUTransferBuffer($this->device->device, $staging);

        return $staging;
    }

    /**
     * An upload transfer buffer holding the memory's rows packed tight, width × 4 bytes each, unmapped: one
     * SDL_ConvertPixels in the texture's own format on both sides, which reads the memory's stride and writes packed rows.
     */
    protected function rows(PixelMemory $from, TextureFormat $format): SDL_GPUTransferBuffer
    {
        $row = $from->width * 4;
        [$staging, $mapped] = $this->mapped($row * $from->height);
        $pixels = SDL3Formats::pixels($format);
        if (! SDL_ConvertPixels($from->width, $from->height, $pixels, $from->address, $from->stride, $pixels, $mapped, $row)) {
            SDL_UnmapGPUTransferBuffer($this->device->device, $staging);
            SDL_ReleaseGPUTransferBuffer($this->device->device, $staging);
            throw SDL3Device::failed('SDL_ConvertPixels');
        }
        SDL_UnmapGPUTransferBuffer($this->device->device, $staging);

        return $staging;
    }

    /** @return array{SDL_GPUTransferBuffer, int} a new upload transfer buffer of $size bytes, and its mapped address */
    protected function mapped(int $size): array
    {
        $info = new SDL_GPUTransferBufferCreateInfo();
        $info->usage = SDL_GPU_TRANSFERBUFFERUSAGE_UPLOAD;
        $info->size = $size;
        $device = $this->device->device;
        $staging = SDL_CreateGPUTransferBuffer($device, $info) ?? throw SDL3Device::failed('SDL_CreateGPUTransferBuffer');
        $mapped = SDL_MapGPUTransferBuffer($device, $staging, false);
        if ($mapped === 0) {
            throw SDL3Device::failed('SDL_MapGPUTransferBuffer');
        }

        return [$staging, $mapped];
    }
}
