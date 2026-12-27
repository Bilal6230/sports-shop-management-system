<?php

namespace App\Support;

use App\Models\ProductSize;

/**
 * Barcodes for the shop's own labels: EAN-13 numbers starting with 20 to 29,
 * the range kept for use inside a shop, so they never match a real product's.
 */
final class Barcode
{
    public static function forSize(ProductSize $size): string
    {
        foreach (range(20, 29) as $prefix) {
            $barcode = self::ean13($prefix.str_pad((string) $size->id, 10, '0', STR_PAD_LEFT));

            // Only taken when someone typed this exact number in by hand.
            if (! ProductSize::where('barcode', $barcode)->exists()) {
                return $barcode;
            }
        }

        throw new \RuntimeException("No free barcode for size {$size->id}.");
    }

    /** Add the check digit to the first 12 digits. */
    public static function ean13(string $digits): string
    {
        $sum = 0;
        foreach (str_split($digits) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 ? 3 : 1);
        }

        return $digits.((10 - $sum % 10) % 10);
    }
}
