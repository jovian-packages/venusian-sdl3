<?php

namespace Jovian\Rendering\SDL3\Drawers;

use SDL_FColor;
use SDL_FPoint;
use SDL_Rect;
use SDL_Vertex;
use Surface\Rendering\Drawer;
use Surface\Contracts\Rendering\DrawerException;
use Surface\Contracts\Rendering\Enums\AlphaModel;
use Surface\Contracts\Rendering\Enums\ChannelOrder;
use Surface\Contracts\Rendering\PixelMemory;
use Surface\Contracts\Rendering\Region;
use WeakMap;

/**
 * SDL draws what SDL draws: rects and triangles, in place, into premultiplied B, G, R, A memory
 * (SDL_PIXELFORMAT_BGRA32). It takes:
 *  - 'clear': SDL_FillSurfaceRect();
 *  - a 'path' of one contour that is a triangle, or an upright rect: SDL_RenderGeometry() on its software renderer.
 * SDL has no polygon fill, no curves and no stroker, so it takes no other command. Its edges are hard, and its
 * software renderer keeps each vertex as the whole pixel it is in.
 *
 * Geometry carries a 1x1 white texture in SDL_BLENDMODE_BLEND: geometry with no texture is drawn in the renderer's
 * draw blend mode, which this binding does not set, and its default writes the color as it is. BLEND of a straight
 * color onto premultiplied memory leaves premultiplied bytes.
 */
final class SDL3CPUDrawer extends Drawer
{
    /** The geometry's blend mode, from the config. */
    private int $blendMode;

    /** @var WeakMap<PixelMemory, SDL3CPUTarget> SDL's surface, renderer and texture over a memory, for as long as the memory lives */
    private WeakMap $targets;

    private SDL_FPoint $texel;

    public function __construct(array $config = [])
    {
        parent::__construct($config, 'sdl3.backend.drawing');
        $this->blendMode = ['blend' => SDL_BLENDMODE_BLEND, 'blend_premultiplied' => SDL_BLENDMODE_BLEND_PREMULTIPLIED, 'add' => SDL_BLENDMODE_ADD, 'add_premultiplied' => SDL_BLENDMODE_ADD_PREMULTIPLIED, 'mod' => SDL_BLENDMODE_MOD, 'mul' => SDL_BLENDMODE_MUL, 'none' => SDL_BLENDMODE_NONE][$this->config['blend_mode'] ?? ''] ?? SDL_BLENDMODE_BLEND;
        extension_loaded('sdl3') || throw DrawerException::extensionMissing($this->name(), 'sdl3');
        $this->targets = new WeakMap();
        $this->texel = new SDL_FPoint(0.5, 0.5);
    }

    public function name(): string
    {
        return 'sdl3';
    }

    public function drawsInto(PixelMemory $memory): bool
    {
        return $memory->alpha === AlphaModel::PREMULTIPLIED;
    }

    public function takes(array $command): bool
    {
        return match ($command[0] ?? null) {
            'clear' => true,
            // SDL has no gradients: a path painted with one is passed over
            'path' => is_int($command[3] ?? null) && count($command[1]) === 1 && $this->isTriangleOrUprightRect($command[1][0]),
            // a shape the recorder lowered to triangles: all of them in one SDL_RenderGeometry
            'triangles' => is_int($command[2] ?? null),
            default => false,
        };
    }

    public function draw(array $commands, PixelMemory $into, Region $clip): void
    {
        if (! $this->drawsInto($into)) {
            throw DrawerException::doesNotDrawInto($this->name(), $into);
        }

        $target = $this->targets[$into] ??= new SDL3CPUTarget($into, $this->blendMode);

        $clipRect = new SDL_Rect($clip->x, $clip->y, $clip->width, $clip->height);
        $set = null;      // the command clip the renderer's clip rect was last set from
        $setRect = null;  // and that rect, or null when the two clips do not meet

        foreach ($commands as $command) {
            if (! $this->takes($command)) {
                continue;
            }
            if ($command[0] === 'clear') {
                SDL_FlushRenderer($target->renderer);
                // The software renderer clips by setting the surface's clip rect, which would also clip this fill.
                SDL_SetSurfaceClipRect($target->surface, null);
                SDL_FillSurfaceRect($target->surface, $clipRect, $this->pixel($command[1], $into->order));

                continue;
            }

            // a path carries its colour and clip at 3 and 4, a triangles command at 2 and 3
            $lowered = $command[0] === 'triangles';
            $commandClip = $lowered ? $command[3] : $command[4];
            if ($commandClip !== $set) {
                $area = $clip->intersect($commandClip);
                $setRect = $area === null ? null : new SDL_Rect($area->x, $area->y, $area->width, $area->height);
                $set = $commandClip;
                $setRect === null || SDL_SetRenderClipRect($target->renderer, $setRect);
            }
            if ($setRect === null) {
                continue;
            }

            if ($lowered) {
                if ($command[1] === []) {
                    continue;
                }
                $color = $this->color($command[2]);
                $vertices = [];
                foreach ($command[1] as [$x0, $y0, $x1, $y1, $x2, $y2]) {
                    $vertices[] = new SDL_Vertex(new SDL_FPoint($x0, $y0), $color, $this->texel);
                    $vertices[] = new SDL_Vertex(new SDL_FPoint($x1, $y1), $color, $this->texel);
                    $vertices[] = new SDL_Vertex(new SDL_FPoint($x2, $y2), $color, $this->texel);
                }
                SDL_RenderGeometry($target->renderer, $target->texture, $vertices, count($vertices), null, 0);

                continue;
            }

            $color = $this->color($command[3]);
            $vertices = [];
            foreach ($command[1][0] as [$x, $y]) {
                $vertices[] = new SDL_Vertex(new SDL_FPoint($x, $y), $color, $this->texel);
            }
            count($vertices) === 3
                ? SDL_RenderGeometry($target->renderer, $target->texture, $vertices, 3, null, 0)
                : SDL_RenderGeometry($target->renderer, $target->texture, $vertices, 4, [0, 1, 2, 0, 2, 3], 6);
        }

        SDL_FlushRenderer($target->renderer);
    }

    /**
     * Three points, or the four corners of an upright rect in order round it.
     *
     * @param list<array{int|float, int|float}> $points
     */
    private function isTriangleOrUprightRect(array $points): bool
    {
        if (count($points) === 3) {
            return true;
        }
        if (count($points) !== 4) {
            return false;
        }
        [$a, $b, $c, $d] = $points;

        return ($a[1] == $b[1] && $b[0] == $c[0] && $c[1] == $d[1] && $d[0] == $a[0])
            || ($a[0] == $b[0] && $b[1] == $c[1] && $c[0] == $d[0] && $d[1] == $a[1]);
    }

    /** 0xRRGGBBAA, not multiplied, as SDL's float color. */
    private function color(int $rgba): SDL_FColor
    {
        $color = new SDL_FColor();
        $color->r = (($rgba >> 24) & 0xFF) / 255;
        $color->g = (($rgba >> 16) & 0xFF) / 255;
        $color->b = (($rgba >> 8) & 0xFF) / 255;
        $color->a = ($rgba & 0xFF) / 255;

        return $color;
    }

    /** 0xRRGGBBAA, not multiplied, as the 32-bit value whose bytes in memory are premultiplied B, G, R, A. */
    private function pixel(int $rgba, ChannelOrder $order): int
    {
        $a = $rgba & 0xFF;
        $b = intdiv((($rgba >> 8) & 0xFF) * $a + 127, 255);
        $g = intdiv((($rgba >> 16) & 0xFF) * $a + 127, 255);
        $r = intdiv((($rgba >> 24) & 0xFF) * $a + 127, 255);

        return unpack('L', $order === ChannelOrder::RGBA ? pack('C4', $r, $g, $b, $a) : pack('C4', $b, $g, $r, $a))[1];
    }
}
