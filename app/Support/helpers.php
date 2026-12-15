<?php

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
