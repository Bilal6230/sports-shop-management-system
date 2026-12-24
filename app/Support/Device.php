<?php

namespace App\Support;

/** Turns a browser's user agent into something a shop owner can read. */
final class Device
{
    public static function describe(?string $userAgent): string
    {
        $userAgent ??= '';

        // Order matters: Edge and Opera also say "Chrome", and Chrome says "Safari".
        $browser = self::firstMatch($userAgent, ['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $system = self::firstMatch($userAgent, ['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux']);

        return match (true) {
            $browser && $system => "{$browser} on {$system}",
            default => $browser ?? $system ?? 'Unknown device',
        };
    }

    /** @param  array<string, string>  $names */
    private static function firstMatch(string $userAgent, array $names): ?string
    {
        foreach ($names as $needle => $name) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return null;
    }
}
