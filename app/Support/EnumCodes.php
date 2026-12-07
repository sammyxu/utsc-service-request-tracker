<?php

declare(strict_types=1);

namespace App\Support;

use BackedEnum;

/**
 * An enum's codes as messages list them, joined with " | ": "low | medium | high".
 * Messages that list valid values read them from the enum, so they follow the
 * lifecycle and the category list if either changes.
 */
final class EnumCodes
{
    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public static function of(string $enum): string
    {
        return implode(' | ', array_map(fn (BackedEnum $case): string => (string) $case->value, $enum::cases()));
    }
}
