<?php

namespace App\Support;

/**
 * Launch images for iPhones when the app opens from the home screen (iOS does not build one from
 * the manifest). Files live in public/splash: the app color with the Teamras mark in the middle.
 * Android and desktop Chrome build their splash from manifest.webmanifest instead.
 */
class SplashScreens
{
    /**
     * Portrait screens as [CSS width, CSS height, pixel ratio].
     *
     * @var list<array{0: int, 1: int, 2: int}>
     */
    public const SCREENS = [
        [440, 956, 3], // 16 Pro Max
        [430, 932, 3], // 14/15 Pro Max, 15/16 Plus
        [402, 874, 3], // 16 Pro
        [393, 852, 3], // 14 Pro, 15, 15 Pro, 16
        [428, 926, 3], // 12/13 Pro Max, 14 Plus
        [390, 844, 3], // 12, 13, 14
        [375, 812, 3], // X, XS, 11 Pro, 12/13 mini
        [414, 896, 3], // XS Max, 11 Pro Max
        [414, 896, 2], // XR, 11
        [375, 667, 2], // SE, 8
    ];

    /**
     * @return list<array{file: string, media: string}>
     */
    public static function all(): array
    {
        return array_map(fn (array $screen): array => [
            'file' => sprintf('splash-%dx%d.png', $screen[0] * $screen[2], $screen[1] * $screen[2]),
            'media' => sprintf(
                '(device-width: %dpx) and (device-height: %dpx) and (-webkit-device-pixel-ratio: %d) and (orientation: portrait)',
                ...$screen,
            ),
        ], self::SCREENS);
    }
}
