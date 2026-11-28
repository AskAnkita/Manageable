<?php

namespace App\Enums;

/**
 * Ready-made colour schemes for the booking confirmation email. Picking one
 * fills in every colour at once; each of those colours can then be changed on
 * its own.
 *
 * These are deliberately separate from `ColourScheme`: an email is painted with
 * literal hex values in inline styles, because no mail client can be relied on
 * for custom properties or `color-mix()`, so every shade the email needs has to
 * exist here rather than being derived at render time. The scheme names match
 * the booking page's so the two read as one product.
 */
enum EmailScheme: string
{
    case Classic = 'classic';
    case Paper = 'paper';
    case Mist = 'mist';
    case Sand = 'sand';
    case Slate = 'slate';
    case Charcoal = 'charcoal';
    case Midnight = 'midnight';
    case Forest = 'forest';

    public function label(): string
    {
        return match ($this) {
            self::Classic => 'Classic',
            self::Paper => 'Paper',
            self::Mist => 'Mist',
            self::Sand => 'Sand',
            self::Slate => 'Slate',
            self::Charcoal => 'Charcoal',
            self::Midnight => 'Midnight',
            self::Forest => 'Forest',
        };
    }

    /**
     * Every colour the email is painted from.
     *
     * @return array{canvas: string, card: string, accent: string, ink: string, ink_soft: string, line: string, subtle: string}
     */
    public function colours(): array
    {
        return match ($this) {
            self::Classic => [
                'canvas' => '#f1f1f1', 'card' => '#ffffff', 'accent' => '#4f46e5',
                'ink' => '#1a1a1a', 'ink_soft' => '#616161', 'line' => '#e3e3e3', 'subtle' => '#f7f7f7',
            ],
            self::Paper => [
                'canvas' => '#f3ece0', 'card' => '#fbf7f0', 'accent' => '#9a6b2f',
                'ink' => '#221c14', 'ink_soft' => '#6b6155', 'line' => '#e6ddcd', 'subtle' => '#f5efe4',
            ],
            self::Mist => [
                'canvas' => '#e3e9f1', 'card' => '#eef1f5', 'accent' => '#0b5cd5',
                'ink' => '#16202b', 'ink_soft' => '#5a6672', 'line' => '#d6dde5', 'subtle' => '#e7ebf1',
            ],
            self::Sand => [
                'canvas' => '#e8dcca', 'card' => '#f2e9dd', 'accent' => '#b4541f',
                'ink' => '#2a2118', 'ink_soft' => '#6f6353', 'line' => '#ddd0bd', 'subtle' => '#ece2d3',
            ],
            self::Slate => [
                'canvas' => '#22262c', 'card' => '#2c3038', 'accent' => '#6ea8fe',
                'ink' => '#f2f4f7', 'ink_soft' => '#aab3bf', 'line' => '#3f4651', 'subtle' => '#343942',
            ],
            self::Charcoal => [
                'canvas' => '#141414', 'card' => '#1e1e1e', 'accent' => '#8b5cf6',
                'ink' => '#f4f4f4', 'ink_soft' => '#a8a8a8', 'line' => '#353535', 'subtle' => '#262626',
            ],
            self::Midnight => [
                'canvas' => '#0a0f1a', 'card' => '#101624', 'accent' => '#60a5fa',
                'ink' => '#eef2ff', 'ink_soft' => '#9aa6c0', 'line' => '#26304a', 'subtle' => '#161e30',
            ],
            self::Forest => [
                'canvas' => '#0e1a16', 'card' => '#15241f', 'accent' => '#34d399',
                'ink' => '#eef6f1', 'ink_soft' => '#9ab5a7', 'line' => '#27392f', 'subtle' => '#1a2c25',
            ],
        };
    }

    /**
     * What each editable colour is called in the editor, in the order shown.
     *
     * @return array<string, string>
     */
    public static function swatchLabels(): array
    {
        return [
            'accent' => 'Button and accents',
            'card' => 'Card background',
            'canvas' => 'Around the card',
            'ink' => 'Text',
            'ink_soft' => 'Muted text',
            'line' => 'Lines and dividers',
            'subtle' => 'Detail rows',
        ];
    }
}
