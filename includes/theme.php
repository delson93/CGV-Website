<?php
function themeColor(array $settings): string {
    $color = $settings['theme_background'] ?? '#0a1511';
    return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? strtolower($color) : '#0a1511';
}

function themeVariables(array $settings): array {
    $color = themeColor($settings);
    $rgb = array_map('hexdec', str_split(substr($color, 1), 2));
    $linear = array_map(static function ($v) {
        $v /= 255;
        return $v <= 0.04045 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
    }, $rgb);
    $light = $linear[0] * .2126 + $linear[1] * .7152 + $linear[2] * .0722 > .179;
    $panel = static function (float $amount) use ($rgb, $light): string {
        $target = $light ? 0 : 255;
        return '#' . implode('', array_map(static fn($v) => str_pad(dechex((int)round($v + ($target - $v) * $amount)), 2, '0', STR_PAD_LEFT), $rgb));
    };
    return [
        '--ink' => $color, '--ink-rgb' => implode(',', $rgb),
        '--ink2' => $panel(.035), '--ink3' => $panel(.07),
        '--ivory' => $light ? '#101510' : '#ffffff',
        '--cream' => $light ? '#141a15' : '#ffffff',
        '--mute' => $light ? '#1c241e' : '#f6efe0',
        '--gold' => $light ? '#44300a' : '#f3d994',
        '--gold-hi' => $light ? '#44300a' : '#f3d994',
        '--scheme' => $light ? 'light' : 'dark',
        '--bg' => $color, '--card' => $panel(.035),
        '--text' => $light ? '#101510' : '#ffffff',
    ];
}

function renderTheme(array $settings): void {
    // No administrator input is emitted until it passes the strict hex colour validator.
    echo '<style id="venue-theme">:root{';
    foreach (themeVariables($settings) as $name => $value) echo $name . ':' . $value . ';';
    echo '}</style>';
}
