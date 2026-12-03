<?php

namespace Jovian\Rendering\SDL3\Gpu;

use SDL_Window;
use WeakReference;
use Surface\Contracts\Gpu\Device;
use Surface\Contracts\Gpu\GpuDriver;
use Surface\Contracts\Gpu\SwapTarget;
use Surface\Contracts\Gpu\GpuException;

/**
 * The 'sdl3' GPU driver: one SDL GPU device for the process, taking Metal's shading language and SPIR-V as the
 * platform's backend does, and the SDL windows it presents into, known by their native handle.
 */
class SDL3GpuDriver implements GpuDriver
{
    protected static ?SDL3Device $device = null;

    /** @var array<int, WeakReference<SDL3SwapTarget>> */
    protected array $targets = [];

    public function __construct()
    {
        $this->validateInstallation();
    }

    public function takes(): array
    {
        return [SDL_Window::class];
    }

    /** SDL makes a GPU device only once its video subsystem is started; SDL counts each start, the stager's too. */
    public function device(): Device
    {
        if (is_null(self::$device)) {
            if (! SDL_Init(SDL_INIT_VIDEO)) {
                throw SDL3Device::failed('SDL_Init');
            }
            $native = SDL_CreateGPUDevice(SDL_GPU_SHADERFORMAT_MSL | SDL_GPU_SHADERFORMAT_SPIRV, false, null)
                ?? throw SDL3Device::failed('SDL_CreateGPUDevice');
            self::$device = new SDL3Device($native);
        }

        return self::$device;
    }

    public function target(object $lent): SwapTarget
    {
        if (! $lent instanceof SDL_Window) {
            throw new GpuException('The sdl3 driver presents into an '.SDL_Window::class.', not a '.$lent::class.'.');
        }
        foreach ($this->targets as $handle => $kept) {
            if (is_null($kept->get())) {
                unset($this->targets[$handle]);
            }
        }
        $handle = $lent->pointer();
        $target = ($this->targets[$handle] ?? null)?->get();
        if (is_null($target)) {
            /** @var SDL3Device $device */
            $device = $this->device();
            if (! SDL_ClaimWindowForGPUDevice($device->device, $lent)) {
                throw SDL3Device::failed('SDL_ClaimWindowForGPUDevice');
            }
            $target = new SDL3SwapTarget($device, $lent);
            $this->targets[$handle] = WeakReference::create($target);
        }

        return $target;
    }

    protected function validateInstallation(): void
    {
        if (! function_exists('SDL_CreateGPUDevice') || ! function_exists('SDL_memcpy') || ! function_exists('SDL_BindGPUVertexSamplers') || ! function_exists('SDL_ConvertPixels')) {
            throw new GpuException("Missing ext-sdl3 with SDL_CreateGPUDevice(), SDL_BindGPUVertexSamplers(), SDL_memcpy() and SDL_ConvertPixels(): install it using 'pie install php-io-extensions/sdl3'");
        }
    }
}
