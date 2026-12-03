<?php

namespace Jovian\Rendering\SDL3\Contracts;

/** A kind of surface that sets something SDL reads only as its video starts. */
interface PreparesSDL3
{
    /** Sets what the kind needs of SDL before its video starts; called once, as the stager starts it, whatever kind the first window has. */
    public static function beforeSdlStarts(): void;
}
