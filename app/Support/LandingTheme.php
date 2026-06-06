<?php

namespace App\Support;

use Illuminate\Support\Collection;

class LandingTheme
{
    public const DEFAULTS = [
        'page_bg' => '#F7F3EA',
        'surface' => '#FFFFFF',
        'text' => '#1E2521',
        'muted' => '#6F766D',
        'primary' => '#1F6F5B',
        'primary_dark' => '#164C40',
        'accent' => '#B8872D',
        'accent_soft' => '#E8F1EC',
        'border' => '#DDD6C8',
        'info' => '#2F6F73',
        'success' => '#2F855A',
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
                'surface' => '#20372F',
                'text' => '#F7F3EA',
                'muted' => '#C8D4CB',
                'accent' => $theme['accent'],
                'primary' => '#F7F3EA',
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
