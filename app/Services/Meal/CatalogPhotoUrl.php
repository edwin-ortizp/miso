<?php

namespace App\Services\Meal;

final class CatalogPhotoUrl
{
    public static function allowed(string $url): bool
    {
        if (preg_match('~^/images/market/(?:[a-z0-9_-]+/)*[a-z0-9_-]+\.(?:webp|png|jpe?g)$~D', $url)) {
            return true;
        }

        if (! str_starts_with($url, 'https://') || str_contains($url, '\\') || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts) && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    public static function display(?string $url): ?string
    {
        if ($url === null || ! self::allowed($url)) {
            return null;
        }

        // The browser loads links. MiSo does not fetch or proxy remote content.
        return str_starts_with($url, '/') ? asset(ltrim($url, '/')) : $url;
    }
}
