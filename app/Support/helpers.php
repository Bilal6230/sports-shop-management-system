<?php

use App\Support\ShopSettings;

if (! function_exists('rs')) {
    /**
     * Format a whole-rupee amount, e.g. rs(14500) => "Rs. 14,500".
     */
    function rs(int|float $amount, bool $symbol = true): string
    {
        $formatted = number_format(abs($amount));
        $sign = $amount < 0 ? '−' : '';

        return $symbol ? "{$sign}".config('shop.currency')." {$formatted}" : "{$sign}{$formatted}";
    }
}

if (! function_exists('setting')) {
    /**
     * A value from the Settings page, e.g. setting('sales.return_days').
     */
    function setting(string $key): mixed
    {
        return app(ShopSettings::class)->get($key);
    }
}
