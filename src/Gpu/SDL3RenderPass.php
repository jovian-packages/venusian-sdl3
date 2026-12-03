<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_Rect;
use SDL_GPUViewport;
use SDL_GPURenderPass;
use SDL_GPUBufferBinding;
use SDL_GPUCommandBuffer;
use InvalidArgumentException;
use SDL_GPUTextureSamplerBinding;
use Surface\Gpu\PassSpec;
use Surface\Contracts\Gpu\Buffer;
use Surface\Contracts\Gpu\Sampler;
use Surface\Contracts\Gpu\Texture;
use Surface\Contracts\Gpu\Pipeline;
use Surface\Contracts\Gpu\RenderPass;
use Surface\Contracts\Gpu\IndexFormat;
use Surface\Contracts\Gpu\ShaderStage;
use Surface\Contracts\Gpu\GpuException;

/**
 * An SDL render pass. SDL's orientation is topside's: +Y of clip space is up and a target's first row is its top. A
 * uniform block's values are pushed on the command buffer the pass is in, and hold for the draws after them.
 */
class SDL3RenderPass implements RenderPass
{
    public function __construct(
        protected readonly SDL3Device $device,
        protected readonly SDL_GPUCommandBuffer $commands,
        protected readonly SDL_GPURenderPass $pass,
        protected readonly PassSpec $spec,
    ) {}

    public function pipeline(Pipeline $pipeline): void
    {
        $this->device->mine($pipeline);
        /** @var SDL3Pipeline $pipeline */
        $wanted = $pipeline->spec;
        /** @var SDL3Texture $color */
        $color = $this->spec->color;
        if ($wanted->format !== $color->format()) {
            throw GpuException::pipelineNotForPass('color format', $wanted->format->name, $color->format()->name);
        }
        if ($wanted->samples !== $color->samples) {
            throw GpuException::pipelineNotForPass('sample count', (string) $wanted->samples, (string) $color->samples);
        }
        if (is_null($wanted->stencil) !== is_null($this->spec->stencil)) {
            throw GpuException::pipelineNotForPass('stencil target', is_null($wanted->stencil) ? 'none' : 'one', is_null($this->spec->stencil) ? 'none' : 'one');
        }
        SDL_BindGPUGraphicsPipeline($this->pass, $pipeline->pipeline);
    }

    public function viewport(float $x, float $y, float $width, float $height): void
    {
        $viewport = new SDL_GPUViewport();
        $viewport->x = $x;
        $viewport->y = $y;
        $viewport->w = $width;
        $viewport->h = $height;
        $viewport->min_depth = 0.0;
        $viewport->max_depth = 1.0;
        SDL_SetGPUViewport($this->pass, $viewport);
    }

    public function scissor(int $x, int $y, int $width, int $height): void
    {
        [$targetWidth, $targetHeight] = $this->spec->color->size();
        $left = min($targetWidth, max(0, $x));
        $top = min($targetHeight, max(0, $y));
        $rect = new SDL_Rect();
        $rect->x = $left;
        $rect->y = $top;
        $rect->w = max($left, min($targetWidth, $x + $width)) - $left;
        $rect->h = max($top, min($targetHeight, $y + $height)) - $top;
        SDL_SetGPUScissor($this->pass, $rect);
    }

    public function stencilReference(int $reference): void
    {
        if ($reference < 0 || $reference > 0xFF) {
            throw new InvalidArgumentException("A stencil reference is 0 to 255, got {$reference}.");
        }
        SDL_SetGPUStencilReference($this->pass, $reference);
    }

    public function vertices(int $slot, Buffer $buffer, int $offset = 0): void
    {
        $this->device->mine($buffer);
        /** @var SDL3Buffer $buffer */
        SDL_BindGPUVertexBuffers($this->pass, $slot, [$this->binding($buffer, $offset)], 1);
    }

    public function indices(Buffer $buffer, IndexFormat $format, int $offset = 0): void
    {
        $this->device->mine($buffer);
        /** @var SDL3Buffer $buffer */
        SDL_BindGPUIndexBuffer($this->pass, $this->binding($buffer, $offset), SDL3Formats::index($format));
    }

    public function textures(ShaderStage $stage, int $slot, Texture $texture, Sampler $sampler): void
    {
        $this->device->mine($texture);
        $this->device->mine($sampler);
        /** @var SDL3Texture $texture */
        /** @var SDL3Sampler $sampler */
        $binding = new SDL_GPUTextureSamplerBinding();
        $binding->texture = $texture->texture;
        $binding->sampler = $sampler->sampler;
        match ($stage) {
            ShaderStage::VERTEX => SDL_BindGPUVertexSamplers($this->pass, $slot, [$binding], 1),
            ShaderStage::FRAGMENT => SDL_BindGPUFragmentSamplers($this->pass, $slot, [$binding], 1),
        };
    }

    public function uniforms(ShaderStage $stage, int $slot, string $values): void
    {
        match ($stage) {
            ShaderStage::VERTEX => SDL_PushGPUVertexUniformData($this->commands, $slot, $values, strlen($values)),
            ShaderStage::FRAGMENT => SDL_PushGPUFragmentUniformData($this->commands, $slot, $values, strlen($values)),
        };
    }

    public function draw(int $vertices, int $instances = 1, int $firstVertex = 0): void
    {
        SDL_DrawGPUPrimitives($this->pass, $vertices, $instances, $firstVertex, 0);
    }

    public function drawIndexed(int $indices, int $instances = 1, int $firstIndex = 0): void
    {
        SDL_DrawGPUIndexedPrimitives($this->pass, $indices, $instances, $firstIndex, 0, 0);
    }

    public function end(): void
    {
        SDL_EndGPURenderPass($this->pass);
    }

    protected function binding(SDL3Buffer $buffer, int $offset): SDL_GPUBufferBinding
    {
        $binding = new SDL_GPUBufferBinding();
        $binding->buffer = $buffer->buffer;
        $binding->offset = $offset;

        return $binding;
    }
}
