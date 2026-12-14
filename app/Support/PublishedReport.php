<?php

namespace App\Support;

final class PublishedReport
{
    /** Old imports can contain a JSON string wrapping the original JSON object. */
    public static function decode(mixed $payload): ?array
    {
        for ($i = 0; $i < 2 && is_string($payload); $i++) {
            $payload = json_decode($payload, true);
        }

        if (! is_array($payload)
            || ! is_string($payload['period']['from'] ?? null)
            || ! is_string($payload['period']['until'] ?? null)
            || ! is_numeric($payload['summary']['income'] ?? null)
            || ! is_numeric($payload['summary']['total_expense'] ?? $payload['summary']['expense'] ?? null)) {
            return null;
        }

        foreach (['operational', 'available_for_assistance'] as $key) {
            if (isset($payload['summary'][$key]) && ! is_numeric($payload['summary'][$key])) {
                return null;
            }
        }

        return $payload;
    }
}
