<?php

declare(strict_types=1);

use Surface\Gpu\Gpu;
use Surface\Gpu\PassSpec;
use Surface\Gpu\BufferSpec;
use Surface\Gpu\ShaderCode;
use Surface\Gpu\TextureSpec;
use Surface\Gpu\StencilSpec;
use Surface\Gpu\SamplerSpec;
use Surface\Gpu\ShaderSource;
use Surface\Gpu\VertexLayout;
use Surface\Gpu\PipelineSpec;
use Surface\Contracts\Gpu\Feature;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Contracts\Gpu\BufferUse;
use Surface\Contracts\Gpu\TextureUse;
use Surface\Contracts\Gpu\ShaderStage;
use Surface\Contracts\Gpu\GpuException;
use Surface\Contracts\Gpu\TextureFormat;
use Jovian\Rendering\SDL3\Gpu\SDL3Device;
use Surface\Contracts\Gpu\CompareFunction;
use Jovian\Rendering\SDL3\Gpu\SDL3Formats;
use Jovian\Rendering\SDL3\Gpu\SDL3GpuDriver;

beforeEach(function (): void {
    try {
        device();
    } catch (GpuException) {
        $this->markTestSkipped('This machine has no device SDL\'s GPU API can use.');
    }
});

afterEach(fn () => freeMemory());

it('is the GPU driver registered as sdl3, with one device for the process', function (): void {
    expect(Gpu::driver('sdl3'))->toBeInstanceOf(SDL3GpuDriver::class)
        ->and(Gpu::device())->toBeInstanceOf(SDL3Device::class)
        ->and((new SDL3GpuDriver())->device())->toBe(Gpu::device())
        ->and(Gpu::driver()->takes())->toBe([SDL_Window::class]);
});

it('takes the shading language SDL answers for this platform, msl on a Mac, and compute', function (): void {
    expect(device()->languages())->toBe(PHP_OS_FAMILY === 'Darwin' ? ['msl'] : ['spirv'])
        ->and(device()->supports(Feature::COMPUTE))->toBeTrue();
});

it('renders into each of the three formats, made as targets and cleared', function (): void {
    $color = target(4, 4);
    $other = target(4, 4, TextureFormat::BGRA8);
    $stencil = target(4, 4, TextureFormat::DEPTH_STENCIL);
    pass(new PassSpec($color, stencil: $stencil), fn () => null);
    pass(new PassSpec($other), fn () => null);

    expect(device()->renders(TextureFormat::RGBA8))->toBeTrue()
        ->and(device()->renders(TextureFormat::BGRA8))->toBeTrue()
        ->and(device()->renders(TextureFormat::DEPTH_STENCIL))->toBeTrue()
        ->and($stencil->format())->toBe(TextureFormat::DEPTH_STENCIL);
});

it('answers the samples SDL takes for a format, and refuses more by name where SDL would take fewer', function (): void {
    $samples = device()->samples(TextureFormat::RGBA8);
    /** @var SDL3Device $device */
    $device = device();

    expect(SDL_GPUTextureSupportsSampleCount($device->device, SDL_GPU_TEXTUREFORMAT_R8G8B8A8_UNORM, SDL3Formats::samples($samples)))->toBeTrue()
        ->and(fn () => target(4, 4, samples: $samples * 2))
        ->toThrow(GpuException::class, "The 4 by 4 RGBA8 texture cannot be made: the device takes at most {$samples} samples of it.");
});

it('reads a color texture in its own byte order and no other', function (): void {
    expect(device()->reads(TextureFormat::RGBA8, FormatSpec::rgba8Premultiplied()))->toBeTrue()
        ->and(device()->reads(TextureFormat::RGBA8, FormatSpec::rgba8Straight()))->toBeTrue()
        ->and(device()->reads(TextureFormat::BGRA8, FormatSpec::bgra8Premultiplied()))->toBeTrue()
        ->and(device()->reads(TextureFormat::RGBA8, FormatSpec::bgra8Premultiplied()))->toBeFalse()
        ->and(device()->reads(TextureFormat::DEPTH_STENCIL, FormatSpec::rgba8Premultiplied()))->toBeFalse();
});

it('refuses code in no language it takes, and code SDL refuses, with SDL\'s own text', function (): void {
    expect(fn () => device()->shader(new ShaderCode(ShaderStage::VERTEX, 0, 0, ['spirv' => new ShaderSource('code', 'main')])))
        ->toThrow(GpuException::class, 'The shader is given in spirv and the device takes: msl.')
        ->and(fn () => device()->shader(new ShaderCode(ShaderStage::VERTEX, 0, 0, ['msl' => new ShaderSource('vertex float4 broken(', 'broken')])))
        ->toThrow(GpuException::class, 'The card refused the shader: ')
        ->and(fn () => shader(ShaderStage::VERTEX, 'missing'))
        ->toThrow(GpuException::class, 'The card refused the shader: ');
});

it('makes a pipeline when it is asked for, and refuses one SDL refuses', function (): void {
    $vertex = shader(ShaderStage::VERTEX, 'placed');
    $fragment = shader(ShaderStage::FRAGMENT, 'solid', uniformSlots: 1);

    expect(fn () => device()->pipeline(new PipelineSpec($vertex, $fragment, new VertexLayout(), TextureFormat::RGBA8)))
        ->toThrow(GpuException::class, 'The card refused the pipeline: ');
});

it('refuses a pipeline in a pass of another shape, by name', function (): void {
    $vertex = shader(ShaderStage::VERTEX, 'covering');
    $fragment = shader(ShaderStage::FRAGMENT, 'solid', uniformSlots: 1);
    $samples = device()->samples(TextureFormat::RGBA8);
    $bgra = device()->pipeline(new PipelineSpec($vertex, $fragment, new VertexLayout(), TextureFormat::BGRA8));
    $multisampled = device()->pipeline(new PipelineSpec($vertex, $fragment, new VertexLayout(), TextureFormat::RGBA8, samples: $samples));
    $plain = device()->pipeline(new PipelineSpec($vertex, $fragment, new VertexLayout(), TextureFormat::RGBA8));
    $stenciled = device()->pipeline(new PipelineSpec($vertex, $fragment, new VertexLayout(), TextureFormat::RGBA8, stencil: new StencilSpec(CompareFunction::ALWAYS, writeMask: 0)));
    $commands = device()->commands();
    $pass = $commands->render(new PassSpec(target(4, 4)));
    $stencilCommands = device()->commands();
    $stencilPass = $stencilCommands->render(new PassSpec(target(4, 4), stencil: target(4, 4, TextureFormat::DEPTH_STENCIL)));

    try {
        expect(fn () => $pass->pipeline($bgra))
            ->toThrow(GpuException::class, "The pipeline is for a pass whose color format is BGRA8, and this pass's is RGBA8.")
            ->and(fn () => $pass->pipeline($multisampled))
            ->toThrow(GpuException::class, "The pipeline is for a pass whose sample count is {$samples}, and this pass's is 1.")
            ->and(fn () => $pass->pipeline($stenciled))
            ->toThrow(GpuException::class, "The pipeline is for a pass whose stencil target is one, and this pass's is none.")
            ->and(fn () => $stencilPass->pipeline($plain))
            ->toThrow(GpuException::class, "The pipeline is for a pass whose stencil target is none, and this pass's is one.")
            ->and(fn () => $pass->stencilReference(256))
            ->toThrow(InvalidArgumentException::class, 'A stencil reference is 0 to 255, got 256.');
    } finally {
        $pass->end();
        $stencilPass->end();
        $commands->submit();
        $stencilCommands->submit();
    }
});

it('refuses in a pass what another device made', function (): void {
    $other = new SDL3Device(SDL_CreateGPUDevice(SDL_GPU_SHADERFORMAT_MSL | SDL_GPU_SHADERFORMAT_SPIRV, false, null));
    $theirs = $other->texture(new TextureSpec(4, 4, TextureFormat::RGBA8, [TextureUse::TARGET, TextureUse::SAMPLED]));
    $commands = device()->commands();
    $pass = $commands->render(new PassSpec(target(4, 4)));

    try {
        expect(fn () => device()->commands()->render(new PassSpec($theirs)))
            ->toThrow(GpuException::class, 'A texture, buffer, sampler, shader or pipeline made by another device was given to this one.')
            ->and(fn () => $pass->vertices(0, $other->buffer(new BufferSpec(16, BufferUse::VERTEX))))
            ->toThrow(GpuException::class, 'A texture, buffer, sampler, shader or pipeline made by another device was given to this one.')
            ->and(fn () => $pass->textures(ShaderStage::FRAGMENT, 0, $theirs, device()->sampler(new SamplerSpec())))
            ->toThrow(GpuException::class, 'A texture, buffer, sampler, shader or pipeline made by another device was given to this one.');
    } finally {
        $pass->end();
        $commands->submit();
    }
});


it('presents into an SDL window only', function (): void {
    expect(fn () => Gpu::target(new stdClass()))
        ->toThrow(GpuException::class, 'The sdl3 driver presents into an SDL_Window, not a stdClass.');
});

it('refuses to make a multisampled texture to sample', function (): void {
    expect(fn () => new TextureSpec(4, 4, TextureFormat::RGBA8, [TextureUse::SAMPLED], 4))
        ->toThrow(InvalidArgumentException::class, 'A texture of 4 samples is never sampled; resolve it into one that is.');
});
