<?php

namespace App\Support;

final class ServiceLabel
{
    /** Preserve actual bank, payment method and courier names in historical records. */
    public static function display(?string $value, ?string $fallback = null): ?string
    {
        return blank($value) || preg_match('/xendit|biteship/i', $value) ? $fallback : $value;
    }
}
