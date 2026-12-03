<?php

declare(strict_types=1);

namespace App\Design;

/**
 * Enumerated corner-radius steps, mapped onto DaisyUI's radius variables.
 */
enum RadiusScale: string
{
    case Lg = 'lg';
    case Full = 'full';

    /**
     * @return array<string, string>
     */
    public function variables(): array
    {
        [$selector, $field, $box] = match ($this) {
            self::Lg => ['1rem', '0.5rem', '1rem'],
            self::Full => ['2rem', '2rem', '2rem'],
        };

        return [
            '--radius-selector' => $selector,
            '--radius-field' => $field,
            '--radius-box' => $box,
        ];
    }
}
