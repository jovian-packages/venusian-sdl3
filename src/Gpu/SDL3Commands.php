<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_FColor;
use SDL_GPUCommandBuffer;
use SDL_GPUColorTargetInfo;
use SDL_GPUDepthStencilTargetInfo;
use Surface\Gpu\PassSpec;
use Surface\Contracts\Gpu\CopyPass;
use Surface\Contracts\Gpu\Commands;
use Surface\Contracts\Gpu\RenderPass;

/**
 * One SDL command buffer; submit() hands it to the card and waits for it. A stencil target's depth half is neither
 * loaded nor stored: SDL's packed format has one, and nothing reads it.
 */
class SDL3Commands implements Commands
{
    public function __construct(
        protected readonly SDL3Device $device,
        public readonly SDL_GPUCommandBuffer $buffer,
    ) {}

    public function render(PassSpec $spec): RenderPass
    {
        foreach ([$spec->color, $spec->resolve, $spec->stencil] as $texture) {
            if (! is_null($texture)) {
                $this->device->mine($texture);
            }
        }
        /** @var SDL3Texture $color */
        $color = $spec->color;
        $target = new SDL_GPUColorTargetInfo();
        $target->texture = $color->texture;
        $target->load_op = SDL3Formats::load($spec->load);
        $clear = new SDL_FColor();
        $clear->r = $spec->clear->red;
        $clear->g = $spec->clear->green;
        $clear->b = $spec->clear->blue;
        $clear->a = $spec->clear->alpha;
        $target->clear_color = $clear;
        if (is_null($spec->resolve)) {
            $target->store_op = SDL_GPU_STOREOP_STORE;
        } else {
            /** @var SDL3Texture $resolve */
            $resolve = $spec->resolve;
            $target->resolve_texture = $resolve->texture;
            $target->store_op = SDL_GPU_STOREOP_RESOLVE;
        }
        $depth = null;
        if (! is_null($spec->stencil)) {
            /** @var SDL3Texture $stencil */
            $stencil = $spec->stencil;
            $depth = new SDL_GPUDepthStencilTargetInfo();
            $depth->texture = $stencil->texture;
            $depth->load_op = SDL_GPU_LOADOP_DONT_CARE;
            $depth->store_op = SDL_GPU_STOREOP_DONT_CARE;
            $depth->stencil_load_op = SDL3Formats::load($spec->stencilLoad);
            $depth->stencil_store_op = SDL_GPU_STOREOP_STORE;
            $depth->clear_stencil = $spec->stencilClear;
            $depth->clear_depth = 1.0;
        }
        $pass = SDL_BeginGPURenderPass($this->buffer, [$target], 1, $depth) ?? throw SDL3Device::failed('SDL_BeginGPURenderPass');

        return new SDL3RenderPass($this->device, $this->buffer, $pass, $spec);
    }

    public function copy(): CopyPass
    {
        $pass = SDL_BeginGPUCopyPass($this->buffer) ?? throw SDL3Device::failed('SDL_BeginGPUCopyPass');

        return new SDL3CopyPass($this->device, $pass);
    }

    public function submit(): void
    {
        $this->device->finish($this->buffer);
    }
}
