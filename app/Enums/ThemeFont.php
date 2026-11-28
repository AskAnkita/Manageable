<?php

namespace App\Enums;

/**
 * The typeface the booking page is set in. Only the product's own face is
 * loaded; the others are stacks every device already has.
 */
enum ThemeFont: string
{
    case Sans = 'sans';
    case Serif = 'serif';
    case Mono = 'mono';

    public function label(): string
    {
        return match ($this) {
            self::Sans => 'Sans',
            self::Serif => 'Serif',
            self::Mono => 'Mono',
        };
    }

    public function stack(): string
    {
        return match ($this) {
            self::Sans => "'Instrument Sans', ui-sans-serif, system-ui, sans-serif",
            self::Serif => "'Iowan Old Style', 'Palatino Linotype', Palatino, Georgia, ui-serif, serif",
            self::Mono => "ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Consolas, monospace",
        };
    }
}
