<?php

namespace App\Support;

use App\Models\Setting;

class ThemeHelper
{
    public const THEMES = [
        'emerald' => [
            'label' => 'Hijau Zamrud (Default)',
            '50' => '#ecfdf5',
            '100' => '#d1fae5',
            '200' => '#a7f3d0',
            '300' => '#6ee7b7',
            '400' => '#34d399',
            '500' => '#10b981',
            '600' => '#059669',
            '700' => '#047857',
            '800' => '#065f46',
            '900' => '#064e3b',
            '950' => '#022c22',
        ],
        'blue' => [
            'label' => 'Biru Akademik',
            '50' => '#eff6ff',
            '100' => '#dbeafe',
            '200' => '#bfdbfe',
            '300' => '#93c5fd',
            '400' => '#60a5fa',
            '500' => '#3b82f6',
            '600' => '#2563eb',
            '700' => '#1d4ed8',
            '800' => '#1e40af',
            '900' => '#1e3a8a',
            '950' => '#172554',
        ],
        'indigo' => [
            'label' => 'Indigo Modern',
            '50' => '#eef2ff',
            '100' => '#e0e7ff',
            '200' => '#c7d2fe',
            '300' => '#a5b4fc',
            '400' => '#818cf8',
            '500' => '#6366f1',
            '600' => '#4f46e5',
            '700' => '#4338ca',
            '800' => '#3730a3',
            '900' => '#312e81',
            '950' => '#1e1b4b',
        ],
        'teal' => [
            'label' => 'Teal Sekolah',
            '50' => '#f0fdfa',
            '100' => '#ccfbf1',
            '200' => '#99f6e4',
            '300' => '#5eead4',
            '400' => '#2dd4bf',
            '500' => '#14b8a6',
            '600' => '#0d9488',
            '700' => '#0f766e',
            '800' => '#115e59',
            '900' => '#134e4a',
            '950' => '#042f2e',
        ],
        'slate' => [
            'label' => 'Abu Elegan (Dark Slate)',
            '50' => '#f8fafc',
            '100' => '#f1f5f9',
            '200' => '#e2e8f0',
            '300' => '#cbd5e1',
            '400' => '#94a3b8',
            '500' => '#64748b',
            '600' => '#475569',
            '700' => '#334155',
            '800' => '#1e293b',
            '900' => '#0f172a',
            '950' => '#020617',
        ],
    ];

    public static function activeKey(): string
    {
        $key = (string) Setting::getValue('warna_tema', 'emerald');

        return array_key_exists($key, self::THEMES) ? $key : 'emerald';
    }

    public static function activePalette(): array
    {
        return self::THEMES[self::activeKey()];
    }

    public static function cssVariablesInline(): string
    {
        $p = self::activePalette();

        return sprintf(
            '--theme-50:%s;--theme-100:%s;--theme-200:%s;--theme-300:%s;--theme-400:%s;--theme-500:%s;--theme-600:%s;--theme-700:%s;--theme-800:%s;--theme-900:%s;--theme-950:%s;',
            $p['50'], $p['100'], $p['200'], $p['300'], $p['400'],
            $p['500'], $p['600'], $p['700'], $p['800'], $p['900'], $p['950'],
        );
    }

    public static function logoUrl(): ?string
    {
        $path = Setting::getValue('logo_sekolah');
        if (! $path) {
            return null;
        }

        $ver = Setting::getValue('logo_sekolah_version', '1');

        return route('sekolah.logo', ['v' => $ver]);
    }
}
