<?php

namespace App\Enums;

/**
 * How round the card and its controls are.
 */
enum ThemeCorners: string
{
    case Sharp = 'sharp';
    case Soft = 'soft';
    case Round = 'round';

    public function label(): string
    {
        return match ($this) {
            self::Sharp => 'Sharp',
            self::Soft => 'Soft',
            self::Round => 'Round',
        };
    }

    /**
     * @return array<string, string>
     */
    public function radiusVariables(): array
    {
        return match ($this) {
            self::Sharp => ['--radius-card' => '0.25rem', '--radius-control' => '0.25rem'],
            self::Soft => ['--radius-card' => '0.75rem', '--radius-control' => '0.5rem'],
            self::Round => ['--radius-card' => '1.5rem', '--radius-control' => '999px'],
        };
    }

    /**
     * The same corners in whole pixels, for the confirmation email: mail clients
     * cannot be relied on for `rem` or custom properties, so the email's radii
     * have to be literal values rather than the variables the web pages use.
     *
     * @return array{card: int, control: int}
     */
    public function pixels(): array
    {
        return match ($this) {
            self::Sharp => ['card' => 4, 'control' => 4],
            self::Soft => ['card' => 12, 'control' => 8],
            self::Round => ['card' => 24, 'control' => 999],
        };
    }
}
