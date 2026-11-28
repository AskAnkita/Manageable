<?php

namespace App\Enums;

/**
 * Ready-made colour schemes for the booking card. Picking one fills in every
 * colour at once; each of those colours can then be changed on its own.
 */
enum ColourScheme: string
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
     * Every colour the card is painted from.
     *
     * @return array{card: string, ink: string, ink_soft: string, line: string, accent: string, available: string, available_ink: string, dot: string, disabled: string}
     */
    public function colours(): array
    {
        return match ($this) {
            self::Classic => [
                'card' => '#ffffff', 'ink' => '#1a1a1a', 'ink_soft' => '#616161', 'line' => '#e3e3e3',
                'accent' => '#4f46e5', 'available' => '#eef0fd', 'available_ink' => '#3730a3',
                'dot' => '#4f46e5', 'disabled' => '#b4b4b4',
            ],
            self::Paper => [
                'card' => '#fbf7f0', 'ink' => '#221c14', 'ink_soft' => '#6b6155', 'line' => '#e6ddcd',
                'accent' => '#9a6b2f', 'available' => '#f3e9d8', 'available_ink' => '#6b4a1f',
                'dot' => '#9a6b2f', 'disabled' => '#bdb2a1',
            ],
            self::Mist => [
                'card' => '#eef1f5', 'ink' => '#16202b', 'ink_soft' => '#5a6672', 'line' => '#d6dde5',
                'accent' => '#0b5cd5', 'available' => '#dde7f8', 'available_ink' => '#0a4aa8',
                'dot' => '#0b5cd5', 'disabled' => '#a8b2bd',
            ],
            self::Sand => [
                'card' => '#f2e9dd', 'ink' => '#2a2118', 'ink_soft' => '#6f6353', 'line' => '#ddd0bd',
                'accent' => '#b4541f', 'available' => '#efdcc8', 'available_ink' => '#8a3f17',
                'dot' => '#b4541f', 'disabled' => '#b8a894',
            ],
            self::Slate => [
                'card' => '#2c3038', 'ink' => '#f2f4f7', 'ink_soft' => '#aab3bf', 'line' => '#3f4651',
                'accent' => '#6ea8fe', 'available' => '#363d47', 'available_ink' => '#cfe0ff',
                'dot' => '#6ea8fe', 'disabled' => '#6b7280',
            ],
            self::Charcoal => [
                'card' => '#1e1e1e', 'ink' => '#f4f4f4', 'ink_soft' => '#a8a8a8', 'line' => '#353535',
                'accent' => '#8b5cf6', 'available' => '#2a2535', 'available_ink' => '#d9ccff',
                'dot' => '#8b5cf6', 'disabled' => '#6a6a6a',
            ],
            self::Midnight => [
                'card' => '#101624', 'ink' => '#eef2ff', 'ink_soft' => '#9aa6c0', 'line' => '#26304a',
                'accent' => '#60a5fa', 'available' => '#1b2740', 'available_ink' => '#cfe0ff',
                'dot' => '#60a5fa', 'disabled' => '#5d6a85',
            ],
            self::Forest => [
                'card' => '#15241f', 'ink' => '#eef6f1', 'ink_soft' => '#9ab5a7', 'line' => '#27392f',
                'accent' => '#34d399', 'available' => '#1d3329', 'available_ink' => '#c9f2de',
                'dot' => '#34d399', 'disabled' => '#5f7a6b',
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
            'card' => 'Card background',
            'ink' => 'Text',
            'ink_soft' => 'Muted text',
            'line' => 'Lines and dividers',
            'accent' => 'Buttons and selected day',
            'available' => 'Available dates',
            'available_ink' => 'Available date text',
            'dot' => 'Availability dot',
            'disabled' => 'Unavailable dates',
        ];
    }
}
