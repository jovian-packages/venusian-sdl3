<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_GPUDevice;
use SDL_GPUCommandBuffer;
use SDL_GPUTextureRegion;
use SDL_GPUStencilOpState;
use SDL_GPUVertexAttribute;
use Surface\Gpu\BufferSpec;
use Surface\Gpu\ShaderCode;
use SDL_GPUShaderCreateInfo;
use SDL_GPUBufferCreateInfo;
use Surface\Gpu\StencilFace;
use Surface\Gpu\SamplerSpec;
use Surface\Gpu\TextureSpec;
use SDL_GPUSamplerCreateInfo;
use SDL_GPUTextureCreateInfo;
use Surface\Gpu\PipelineSpec;
use SDL_GPUTextureTransferInfo;
use Surface\Engines\PixelMemory;
use Surface\Contracts\Gpu\Buffer;
use Surface\Contracts\Gpu\Device;
use Surface\Contracts\Gpu\Shader;
use SDL_GPUColorTargetDescription;
use Surface\Contracts\Gpu\Feature;
use Surface\Contracts\Gpu\Sampler;
use Surface\Contracts\Gpu\Texture;
use SDL_GPUVertexBufferDescription;
use Surface\Contracts\Gpu\Commands;
use Surface\Contracts\Gpu\Pipeline;
use Surface\Contracts\Gpu\BufferUse;
use SDL_GPUTransferBufferCreateInfo;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Gpu\TextureUse;
use SDL_GPUGraphicsPipelineCreateInfo;
use Surface\Contracts\Gpu\ShaderStage;
use Surface\Contracts\Gpu\GpuException;
use Surface\Contracts\Gpu\TextureFormat;
use Surface\Contracts\Gpu\CompareFunction;

/**
 * An SDL GPU device. Its languages are the shader formats SDL answers it takes, named msl and spirv. Its stencil
 * format is the packed one the device takes, 24-bit depth with stencil when it can and 32-bit when not.
 */
class SDL3Device implements Device
{
    /** The SDL format DEPTH_STENCIL is on this device. */
    public readonly int $depthStencil;

    public function __construct(public readonly SDL_GPUDevice $device)
    {
        $this->depthStencil = SDL_GPUTextureSupportsFormat($device, SDL_GPU_TEXTUREFORMAT_D24_UNORM_S8_UINT, SDL_GPU_TEXTURETYPE_2D, SDL_GPU_TEXTUREUSAGE_DEPTH_STENCIL_TARGET)
            ? SDL_GPU_TEXTUREFORMAT_D24_UNORM_S8_UINT
            : SDL_GPU_TEXTUREFORMAT_D32_FLOAT_S8_UINT;
    }

    /** SDL answers no feature query; ext-sdl3 binds compute pipelines, which every SDL GPU device runs. */
    public function supports(Feature $feature): bool
    {
        return match ($feature) {
            Feature::COMPUTE => true,
        };
    }

    public function renders(TextureFormat $format): bool
    {
        return SDL_GPUTextureSupportsFormat($this->device, $this->format($format), SDL_GPU_TEXTURETYPE_2D, $this->targetUse($format));
    }

    /** The most samples a target of $format takes, as SDL answers for that format. */
    public function samples(TextureFormat $format): int
    {
        foreach ([8, 4, 2] as $count) {
            if (SDL_GPUTextureSupportsSampleCount($this->device, $this->format($format), SDL3Formats::samples($count))) {
                return $count;
            }
        }

        return 1;
    }

    /** A download keeps a texture's bytes: a color texture is read in its own byte order. */
    public function reads(TextureFormat $format, FormatSpec $memory): bool
    {
        $orders = match ($format) {
            TextureFormat::RGBA8 => [FormatSpec::rgba8Premultiplied(), FormatSpec::rgba8Straight()],
            TextureFormat::BGRA8 => [FormatSpec::bgra8Premultiplied(), FormatSpec::bgra8Straight()],
            TextureFormat::DEPTH_STENCIL => [],
        };
        foreach ($orders as $order) {
            if ($order->equals($memory)) {
                return true;
            }
        }

        return false;
    }

    public function languages(): array
    {
        $formats = SDL_GetGPUShaderFormats($this->device);
        $languages = [];
        if (($formats & SDL_GPU_SHADERFORMAT_MSL) !== 0) {
            $languages[] = 'msl';
        }
        if (($formats & SDL_GPU_SHADERFORMAT_SPIRV) !== 0) {
            $languages[] = 'spirv';
        }

        return $languages;
    }

    public function texture(TextureSpec $spec): Texture
    {
        $most = $this->samples($spec->format);
        if ($spec->samples > $most) {
            throw GpuException::textureNotMade($spec, "the device takes at most {$most} samples of it.");
        }
        $info = new SDL_GPUTextureCreateInfo();
        $info->type = SDL_GPU_TEXTURETYPE_2D;
        $info->format = $this->format($spec->format);
        $usage = 0;
        if ($spec->uses(TextureUse::TARGET)) {
            $usage |= $this->targetUse($spec->format);
        }
        if ($spec->uses(TextureUse::SAMPLED)) {
            $usage |= SDL_GPU_TEXTUREUSAGE_SAMPLER;
        }
        $info->usage = $usage;
        $info->width = $spec->width;
        $info->height = $spec->height;
        $info->layer_count_or_depth = 1;
        $info->num_levels = 1;
        $info->sample_count = SDL3Formats::samples($spec->samples);
        $texture = SDL_CreateGPUTexture($this->device, $info) ?? throw GpuException::textureNotMade($spec, SDL_GetError());

        return new SDL3Texture($this, $texture, $spec->width, $spec->height, $spec->format, $spec->samples, $info->format);
    }

    public function buffer(BufferSpec $spec): Buffer
    {
        $info = new SDL_GPUBufferCreateInfo();
        $info->usage = match ($spec->use) {
            BufferUse::VERTEX => SDL_GPU_BUFFERUSAGE_VERTEX,
            BufferUse::INDEX => SDL_GPU_BUFFERUSAGE_INDEX,
        };
        $info->size = $spec->length;
        $buffer = SDL_CreateGPUBuffer($this->device, $info) ?? throw self::failed('SDL_CreateGPUBuffer');

        return new SDL3Buffer($this, $buffer, $spec->length);
    }

    public function sampler(SamplerSpec $spec): Sampler
    {
        $info = new SDL_GPUSamplerCreateInfo();
        $info->min_filter = SDL3Formats::filter($spec->shrunk);
        $info->mag_filter = SDL3Formats::filter($spec->enlarged);
        $info->mipmap_mode = SDL_GPU_SAMPLERMIPMAPMODE_NEAREST;
        $info->address_mode_u = SDL3Formats::address($spec->across);
        $info->address_mode_v = SDL3Formats::address($spec->down);
        $info->address_mode_w = SDL3Formats::address($spec->down);
        $sampler = SDL_CreateGPUSampler($this->device, $info) ?? throw self::failed('SDL_CreateGPUSampler');

        return new SDL3Sampler($this, $sampler);
    }

    public function shader(ShaderCode $code): Shader
    {
        $language = null;
        foreach ($this->languages() as $name) {
            if (isset($code->sources[$name])) {
                $language = $name;
                break;
            }
        }
        if (is_null($language)) {
            throw GpuException::noLanguage($code->languages(), $this->languages());
        }
        $source = $code->sources[$language];
        $info = new SDL_GPUShaderCreateInfo();
        $info->code = $source->code;
        $info->entrypoint = $source->entryPoint;
        $info->format = $language === 'msl' ? SDL_GPU_SHADERFORMAT_MSL : SDL_GPU_SHADERFORMAT_SPIRV;
        $info->stage = $code->stage === ShaderStage::VERTEX ? SDL_GPU_SHADERSTAGE_VERTEX : SDL_GPU_SHADERSTAGE_FRAGMENT;
        $info->num_samplers = $code->textureSlots;
        $info->num_uniform_buffers = $code->uniformSlots;
        $shader = SDL_CreateGPUShader($this->device, $info) ?? throw GpuException::shaderRefused(SDL_GetError());

        return new SDL3Shader($this, $shader);
    }

    public function pipeline(PipelineSpec $spec): Pipeline
    {
        $this->mine($spec->vertex);
        $this->mine($spec->fragment);
        /** @var SDL3Shader $vertex */
        $vertex = $spec->vertex;
        /** @var SDL3Shader $fragment */
        $fragment = $spec->fragment;
        $info = new SDL_GPUGraphicsPipelineCreateInfo();
        $info->vertex_shader = $vertex->shader;
        $info->fragment_shader = $fragment->shader;
        $buffers = [];
        foreach ($spec->layout->buffers as $slot => $buffer) {
            $description = new SDL_GPUVertexBufferDescription();
            $description->slot = $slot;
            $description->pitch = $buffer->stride;
            $description->input_rate = SDL3Formats::rate($buffer->rate);
            $buffers[] = $description;
        }
        $attributes = [];
        foreach ($spec->layout->attributes as $attribute) {
            $entry = new SDL_GPUVertexAttribute();
            $entry->location = $attribute->location;
            $entry->buffer_slot = $attribute->buffer;
            $entry->format = SDL3Formats::vertex($attribute->format);
            $entry->offset = $attribute->offset;
            $attributes[] = $entry;
        }
        $info->vertex_input_state->vertex_buffer_descriptions = $buffers;
        $info->vertex_input_state->vertex_attributes = $attributes;
        $info->primitive_type = SDL3Formats::primitive($spec->primitive);
        $info->rasterizer_state->fill_mode = SDL_GPU_FILLMODE_FILL;
        $info->rasterizer_state->cull_mode = SDL_GPU_CULLMODE_NONE;
        $info->rasterizer_state->front_face = SDL_GPU_FRONTFACE_COUNTER_CLOCKWISE;
        $info->multisample_state->sample_count = SDL3Formats::samples($spec->samples);
        $color = new SDL_GPUColorTargetDescription();
        $color->format = $this->format($spec->format);
        $color->blend_state->enable_color_write_mask = true;
        $color->blend_state->color_write_mask = $spec->writesColor
            ? SDL_GPU_COLORCOMPONENT_R | SDL_GPU_COLORCOMPONENT_G | SDL_GPU_COLORCOMPONENT_B | SDL_GPU_COLORCOMPONENT_A
            : 0;
        if (! is_null($spec->blend)) {
            $color->blend_state->enable_blend = true;
            $color->blend_state->src_color_blendfactor = SDL3Formats::blendFactor($spec->blend->colorSource);
            $color->blend_state->dst_color_blendfactor = SDL3Formats::blendFactor($spec->blend->colorDestination);
            $color->blend_state->src_alpha_blendfactor = SDL3Formats::blendFactor($spec->blend->alphaSource);
            $color->blend_state->dst_alpha_blendfactor = SDL3Formats::blendFactor($spec->blend->alphaDestination);
            $color->blend_state->color_blend_op = SDL3Formats::blendOperation($spec->blend->operation);
            $color->blend_state->alpha_blend_op = SDL3Formats::blendOperation($spec->blend->operation);
        }
        $info->target_info->color_target_descriptions = [$color];
        if (! is_null($spec->stencil)) {
            $info->target_info->has_depth_stencil_target = true;
            $info->target_info->depth_stencil_format = $this->depthStencil;
            $state = $info->depth_stencil_state;
            $state->enable_stencil_test = true;
            $state->compare_mask = $spec->stencil->readMask;
            $state->write_mask = $spec->stencil->writeMask;
            $state->front_stencil_state = $this->face($spec->stencil->compare, $spec->stencil->front);
            $state->back_stencil_state = $this->face($spec->stencil->compare, $spec->stencil->back);
        }
        $pipeline = SDL_CreateGPUGraphicsPipeline($this->device, $info) ?? throw GpuException::pipelineRefused(SDL_GetError());

        return new SDL3Pipeline($this, $pipeline, $spec);
    }

    public function commands(): Commands
    {
        $buffer = SDL_AcquireGPUCommandBuffer($this->device) ?? throw self::failed('SDL_AcquireGPUCommandBuffer');

        return new SDL3Commands($this, $buffer);
    }

    public function read(Texture $texture, FormatSpec $format): PixelMemory
    {
        $this->mine($texture);
        /** @var SDL3Texture $texture */
        if (! $this->reads($texture->format(), $format)) {
            throw GpuException::formatNotRead($texture->format(), $format);
        }
        if ($texture->samples > 1) {
            throw new GpuException("A texture of {$texture->samples} samples is not read; resolve it into one that is.");
        }
        [$width, $height] = $texture->size();
        $info = new SDL_GPUTransferBufferCreateInfo();
        $info->usage = SDL_GPU_TRANSFERBUFFERUSAGE_DOWNLOAD;
        $info->size = $width * $height * 4;
        $download = SDL_CreateGPUTransferBuffer($this->device, $info) ?? throw self::failed('SDL_CreateGPUTransferBuffer');
        $commands = SDL_AcquireGPUCommandBuffer($this->device) ?? throw self::failed('SDL_AcquireGPUCommandBuffer');
        $copy = SDL_BeginGPUCopyPass($commands) ?? throw self::failed('SDL_BeginGPUCopyPass');
        $region = new SDL_GPUTextureRegion();
        $region->texture = $texture->texture;
        $region->w = $width;
        $region->h = $height;
        $region->d = 1;
        $destination = new SDL_GPUTextureTransferInfo();
        $destination->transfer_buffer = $download;
        $destination->pixels_per_row = $width;
        $destination->rows_per_layer = $height;
        SDL_DownloadFromGPUTexture($copy, $region, $destination);
        SDL_EndGPUCopyPass($copy);
        $this->finish($commands);
        $owner = new SDL3Download($this, $download);
        $address = SDL_MapGPUTransferBuffer($this->device, $download, false);
        if ($address === 0) {
            throw self::failed('SDL_MapGPUTransferBuffer');
        }

        return new PixelMemory($address, $width, $height, $width * 4, $format, $owner);
    }

    /** Submits a command buffer and waits for the card to finish it. */
    public function finish(SDL_GPUCommandBuffer $commands): void
    {
        $fence = SDL_SubmitGPUCommandBufferAndAcquireFence($commands) ?? throw self::failed('SDL_SubmitGPUCommandBufferAndAcquireFence');
        $waited = SDL_WaitForGPUFences($this->device, true, [$fence], 1);
        SDL_ReleaseGPUFence($this->device, $fence);
        if (! $waited) {
            throw self::failed('SDL_WaitForGPUFences');
        }
    }

    /**
     * Refuses a texture, buffer, sampler, shader or pipeline another device made.
     *
     * @throws GpuException When $handle is not this device's.
     */
    public function mine(object $handle): void
    {
        $ours = ($handle instanceof SDL3Texture || $handle instanceof SDL3Buffer || $handle instanceof SDL3Sampler
            || $handle instanceof SDL3Shader || $handle instanceof SDL3Pipeline) && $handle->device === $this;
        if (! $ours) {
            throw GpuException::anotherDevice();
        }
    }

    /** The SDL format of $format on this device. */
    public function format(TextureFormat $format): int
    {
        return $format === TextureFormat::DEPTH_STENCIL ? $this->depthStencil : SDL3Formats::color($format);
    }

    /** An SDL call that answered false or nothing: its name and SDL_GetError(). */
    public static function failed(string $call): GpuException
    {
        return new GpuException("{$call}() failed: ".SDL_GetError());
    }

    protected function targetUse(TextureFormat $format): int
    {
        return $format === TextureFormat::DEPTH_STENCIL ? SDL_GPU_TEXTUREUSAGE_DEPTH_STENCIL_TARGET : SDL_GPU_TEXTUREUSAGE_COLOR_TARGET;
    }

    protected function face(CompareFunction $compare, StencilFace $face): SDL_GPUStencilOpState
    {
        $state = new SDL_GPUStencilOpState();
        $state->compare_op = SDL3Formats::compare($compare);
        $state->fail_op = SDL3Formats::stencil($face->fail);
        $state->depth_fail_op = SDL3Formats::stencil($face->depthFail);
        $state->pass_op = SDL3Formats::stencil($face->pass);

        return $state;
    }
}
