<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_Window;
use SDL_GPUBlitInfo;
use Surface\Contracts\Gpu\Device;
use Surface\Contracts\Gpu\Texture;
use Surface\Contracts\Gpu\SwapTarget;
use Surface\Contracts\Gpu\GpuException;
use Surface\Contracts\Gpu\TextureFormat;

/** An SDL window the device claimed. Its swapchain image has the window's size in pixels, its owner's to set. */
class SDL3SwapTarget implements SwapTarget
{
    public function __construct(
        protected readonly SDL3Device $device,
        public readonly SDL_Window $window,
    ) {}

    public function device(): Device
    {
        return $this->device;
    }

    public function format(): TextureFormat
    {
        $format = SDL_GetGPUSwapchainTextureFormat($this->device->device, $this->window);

        return SDL3Formats::texture($format) ?? throw new GpuException("The window's swapchain is in SDL format {$format}, which is neither RGBA8 nor BGRA8.");
    }

    /** Copies what fits of the texture into the window's next image, from the first row's first texel, and submits it. */
    public function present(Texture $texture): bool
    {
        $this->device->mine($texture);
        /** @var SDL3Texture $texture */
        if ($texture->format() !== $this->format()) {
            throw GpuException::formatNotPresented($texture->format(), $this->format());
        }
        $commands = SDL_AcquireGPUCommandBuffer($this->device->device) ?? throw SDL3Device::failed('SDL_AcquireGPUCommandBuffer');
        $image = null;
        $imageWidth = 0;
        $imageHeight = 0;
        if (! SDL_AcquireGPUSwapchainTexture($commands, $this->window, $image, $imageWidth, $imageHeight)) {
            SDL_CancelGPUCommandBuffer($commands);

            throw SDL3Device::failed('SDL_AcquireGPUSwapchainTexture');
        }
        if (is_null($image)) {
            SDL_SubmitGPUCommandBuffer($commands);

            return false;
        }
        [$width, $height] = $texture->size();
        $blit = new SDL_GPUBlitInfo();
        $blit->source->texture = $texture->texture;
        $blit->source->w = min($width, $imageWidth);
        $blit->source->h = min($height, $imageHeight);
        $blit->destination->texture = $image;
        $blit->destination->w = min($width, $imageWidth);
        $blit->destination->h = min($height, $imageHeight);
        $blit->load_op = SDL_GPU_LOADOP_LOAD;
        $blit->filter = SDL_GPU_FILTER_NEAREST;
        $blit->flip_mode = SDL_FLIP_NONE;
        SDL_BlitGPUTexture($commands, $blit);
        if (! SDL_SubmitGPUCommandBuffer($commands)) {
            throw SDL3Device::failed('SDL_SubmitGPUCommandBuffer');
        }

        return true;
    }

    public function release(): void
    {
        SDL_ReleaseWindowFromGPUDevice($this->device->device, $this->window);
    }
}
