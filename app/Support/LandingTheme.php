<?php

namespace App\Support;

use Illuminate\Support\Collection;

class LandingTheme
{
    public const DEFAULTS = [
        'page_bg' => '#FFF8EE',
        'surface' => '#FFFFFF',
        'text' => '#23291F',
        'muted' => '#66705F',
        'primary' => '#2D6A4F',
        'primary_dark' => '#1B5E3F',
        'accent' => '#F5A623',
        'accent_soft' => '#FFD166',
        'border' => '#E7DCCB',
        'info' => '#3A7C68',
        'success' => '#2D6A4F',
        'danger' => '#B24A3A',
    ];

    public static function fromSettings(Collection|array $settings): array
    {
        $settings = $settings instanceof Collection ? $settings : collect($settings);

        return collect(self::DEFAULTS)
            ->mapWithKeys(fn ($default, $key) => [$key => $settings->get("landing_color_{$key}", $default)])
            ->all();
    }

    public static function sectionDefaults(array $theme, bool $dark = false): array
    {
        if ($dark) {
            return [
                'background' => $theme['primary_dark'],
                'surface' => '#244B39',
                'text' => '#FFF8EE',
                'muted' => '#D9E4D8',
                'accent' => $theme['accent'],
                'primary' => '#FFF8EE',
            ];
        }

        return [
            'background' => $theme['page_bg'],
            'surface' => $theme['surface'],
            'text' => $theme['text'],
            'muted' => $theme['muted'],
            'accent' => $theme['accent'],
            'primary' => $theme['primary'],
        ];
    }

    public static function cssVariables(array $theme): string
    {
        return collect([
            '--navy:' . $theme['primary'],
            '--navy-dk:' . $theme['primary_dark'],
            '--blue:' . $theme['info'],
            '--orange:' . $theme['accent'],
            '--orange-lt:' . $theme['accent_soft'],
            '--green:' . $theme['success'],
            '--light:' . $theme['accent_soft'],
            '--warm:' . $theme['page_bg'],
            '--text:' . $theme['text'],
            '--muted:' . $theme['muted'],
            '--border:' . $theme['border'],
            '--white:' . $theme['surface'],
        ])->implode(';');
    }
}
