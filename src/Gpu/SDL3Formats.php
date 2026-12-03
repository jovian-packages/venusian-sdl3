<?php

namespace Jovian\Rendering\SDL3\Gpu;

use Surface\Contracts\Gpu\VertexRate;
use Surface\Contracts\Gpu\LoadAction;
use Surface\Contracts\Gpu\IndexFormat;
use Surface\Contracts\Gpu\BlendFactor;
use Surface\Contracts\Gpu\VertexFormat;
use Surface\Contracts\Gpu\TextureFormat;
use Surface\Contracts\Gpu\PrimitiveKind;
use Surface\Contracts\Gpu\SamplerFilter;
use Surface\Contracts\Gpu\BlendOperation;
use Surface\Contracts\Gpu\SamplerAddress;
use Surface\Contracts\Gpu\CompareFunction;
use Surface\Contracts\Gpu\StencilOperation;

/** Each case of topside's GPU enums as SDL's GPU API names it. */
class SDL3Formats
{
    /** The two color formats; the depth-stencil format is the device's to choose. */
    public static function color(TextureFormat $format): int
    {
        return match ($format) {
            TextureFormat::RGBA8 => SDL_GPU_TEXTUREFORMAT_R8G8B8A8_UNORM,
            TextureFormat::BGRA8 => SDL_GPU_TEXTUREFORMAT_B8G8R8A8_UNORM,
        };
    }

    /** The SDL pixel format of a color texture's bytes in memory, as SDL_ConvertPixels names it. */
    public static function pixels(TextureFormat $format): int
    {
        return match ($format) {
            TextureFormat::RGBA8 => SDL_PIXELFORMAT_RGBA32,
            TextureFormat::BGRA8 => SDL_PIXELFORMAT_BGRA32,
        };
    }

    /** The texture format of an SDL color format, or null for one topside has no case for. */
    public static function texture(int $format): ?TextureFormat
    {
        return match ($format) {
            SDL_GPU_TEXTUREFORMAT_R8G8B8A8_UNORM => TextureFormat::RGBA8,
            SDL_GPU_TEXTUREFORMAT_B8G8R8A8_UNORM => TextureFormat::BGRA8,
            default => null,
        };
    }

    public static function samples(int $count): int
    {
        return match ($count) {
            1 => SDL_GPU_SAMPLECOUNT_1,
            2 => SDL_GPU_SAMPLECOUNT_2,
            4 => SDL_GPU_SAMPLECOUNT_4,
            8 => SDL_GPU_SAMPLECOUNT_8,
        };
    }

    public static function load(LoadAction $action): int
    {
        return match ($action) {
            LoadAction::CLEAR => SDL_GPU_LOADOP_CLEAR,
            LoadAction::LOAD => SDL_GPU_LOADOP_LOAD,
        };
    }

    public static function blendFactor(BlendFactor $factor): int
    {
        return match ($factor) {
            BlendFactor::ZERO => SDL_GPU_BLENDFACTOR_ZERO,
            BlendFactor::ONE => SDL_GPU_BLENDFACTOR_ONE,
            BlendFactor::SOURCE_COLOR => SDL_GPU_BLENDFACTOR_SRC_COLOR,
            BlendFactor::ONE_MINUS_SOURCE_COLOR => SDL_GPU_BLENDFACTOR_ONE_MINUS_SRC_COLOR,
            BlendFactor::DESTINATION_COLOR => SDL_GPU_BLENDFACTOR_DST_COLOR,
            BlendFactor::ONE_MINUS_DESTINATION_COLOR => SDL_GPU_BLENDFACTOR_ONE_MINUS_DST_COLOR,
            BlendFactor::SOURCE_ALPHA => SDL_GPU_BLENDFACTOR_SRC_ALPHA,
            BlendFactor::ONE_MINUS_SOURCE_ALPHA => SDL_GPU_BLENDFACTOR_ONE_MINUS_SRC_ALPHA,
            BlendFactor::DESTINATION_ALPHA => SDL_GPU_BLENDFACTOR_DST_ALPHA,
            BlendFactor::ONE_MINUS_DESTINATION_ALPHA => SDL_GPU_BLENDFACTOR_ONE_MINUS_DST_ALPHA,
        };
    }

    public static function blendOperation(BlendOperation $operation): int
    {
        return match ($operation) {
            BlendOperation::ADD => SDL_GPU_BLENDOP_ADD,
            BlendOperation::SUBTRACT => SDL_GPU_BLENDOP_SUBTRACT,
            BlendOperation::REVERSE_SUBTRACT => SDL_GPU_BLENDOP_REVERSE_SUBTRACT,
            BlendOperation::MIN => SDL_GPU_BLENDOP_MIN,
            BlendOperation::MAX => SDL_GPU_BLENDOP_MAX,
        };
    }

    public static function compare(CompareFunction $function): int
    {
        return match ($function) {
            CompareFunction::NEVER => SDL_GPU_COMPAREOP_NEVER,
            CompareFunction::LESS => SDL_GPU_COMPAREOP_LESS,
            CompareFunction::EQUAL => SDL_GPU_COMPAREOP_EQUAL,
            CompareFunction::LESS_OR_EQUAL => SDL_GPU_COMPAREOP_LESS_OR_EQUAL,
            CompareFunction::GREATER => SDL_GPU_COMPAREOP_GREATER,
            CompareFunction::NOT_EQUAL => SDL_GPU_COMPAREOP_NOT_EQUAL,
            CompareFunction::GREATER_OR_EQUAL => SDL_GPU_COMPAREOP_GREATER_OR_EQUAL,
            CompareFunction::ALWAYS => SDL_GPU_COMPAREOP_ALWAYS,
        };
    }

    public static function stencil(StencilOperation $operation): int
    {
        return match ($operation) {
            StencilOperation::KEEP => SDL_GPU_STENCILOP_KEEP,
            StencilOperation::ZERO => SDL_GPU_STENCILOP_ZERO,
            StencilOperation::REPLACE => SDL_GPU_STENCILOP_REPLACE,
            StencilOperation::INCREMENT_CLAMP => SDL_GPU_STENCILOP_INCREMENT_AND_CLAMP,
            StencilOperation::DECREMENT_CLAMP => SDL_GPU_STENCILOP_DECREMENT_AND_CLAMP,
            StencilOperation::INVERT => SDL_GPU_STENCILOP_INVERT,
            StencilOperation::INCREMENT_WRAP => SDL_GPU_STENCILOP_INCREMENT_AND_WRAP,
            StencilOperation::DECREMENT_WRAP => SDL_GPU_STENCILOP_DECREMENT_AND_WRAP,
        };
    }

    public static function primitive(PrimitiveKind $kind): int
    {
        return match ($kind) {
            PrimitiveKind::TRIANGLE_LIST => SDL_GPU_PRIMITIVETYPE_TRIANGLELIST,
            PrimitiveKind::TRIANGLE_STRIP => SDL_GPU_PRIMITIVETYPE_TRIANGLESTRIP,
        };
    }

    public static function vertex(VertexFormat $format): int
    {
        return match ($format) {
            VertexFormat::FLOAT => SDL_GPU_VERTEXELEMENTFORMAT_FLOAT,
            VertexFormat::FLOAT2 => SDL_GPU_VERTEXELEMENTFORMAT_FLOAT2,
            VertexFormat::FLOAT3 => SDL_GPU_VERTEXELEMENTFORMAT_FLOAT3,
            VertexFormat::FLOAT4 => SDL_GPU_VERTEXELEMENTFORMAT_FLOAT4,
            VertexFormat::UBYTE4_NORMALIZED => SDL_GPU_VERTEXELEMENTFORMAT_UBYTE4_NORM,
        };
    }

    public static function rate(VertexRate $rate): int
    {
        return match ($rate) {
            VertexRate::VERTEX => SDL_GPU_VERTEXINPUTRATE_VERTEX,
            VertexRate::INSTANCE => SDL_GPU_VERTEXINPUTRATE_INSTANCE,
        };
    }

    public static function index(IndexFormat $format): int
    {
        return match ($format) {
            IndexFormat::UINT16 => SDL_GPU_INDEXELEMENTSIZE_16BIT,
            IndexFormat::UINT32 => SDL_GPU_INDEXELEMENTSIZE_32BIT,
        };
    }

    public static function filter(SamplerFilter $filter): int
    {
        return match ($filter) {
            SamplerFilter::NEAREST => SDL_GPU_FILTER_NEAREST,
            SamplerFilter::LINEAR => SDL_GPU_FILTER_LINEAR,
        };
    }

    public static function address(SamplerAddress $address): int
    {
        return match ($address) {
            SamplerAddress::CLAMP_TO_EDGE => SDL_GPU_SAMPLERADDRESSMODE_CLAMP_TO_EDGE,
            SamplerAddress::REPEAT => SDL_GPU_SAMPLERADDRESSMODE_REPEAT,
            SamplerAddress::MIRRORED_REPEAT => SDL_GPU_SAMPLERADDRESSMODE_MIRRORED_REPEAT,
        };
    }
}
