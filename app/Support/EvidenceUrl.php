<?php

namespace App\Support;

class EvidenceUrl
{
    /**
     * Resolve an evidence URL so internal API URLs (Kelompok 2 Tridharma & Kelompok 3 Akreditasi)
     * are proxied through the authenticated Laravel endpoint instead of opened raw in browser.
     */
    public static function resolve(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        if (self::isInternalApiUrl($trimmed)) {
            return route('evidence.open', ['url' => $trimmed]);
        }

        return $trimmed;
    }

    /**
     * Determine whether a URL targets either Kelompok 2 (Tridharma) or Kelompok 3 (Akreditasi) API.
     */
    public static function isInternalApiUrl(string $url): bool
    {
        return self::isTridharmaUrl($url) || self::isAkreditasiUrl($url);
    }

    /**
     * Determine whether a URL targets the Kelompok 2 (Tridharma) API.
     */
    public static function isTridharmaUrl(string $url): bool
    {
        return self::matchesConfiguredUrl($url, ['tridharma.fayra.my.id'], self::tridharmaPrefixes());
    }

    /**
     * Determine whether a URL targets the Kelompok 3 (Akreditasi) API.
     */
    public static function isAkreditasiUrl(string $url): bool
    {
        return self::matchesConfiguredUrl($url, ['akreditasi.fayra.my.id'], self::akreditasiPrefixes());
    }

    /**
     * Return configured Kelompok 2 (Tridharma / Evidence) base URLs.
     *
     * @return array<int, string>
     */
    public static function tridharmaPrefixes(): array
    {
        return self::normalizePrefixes([
            config('services.tridharma.base_url'),
            config('services.evidence.base_url'),
            'https://tridharma.fayra.my.id/api',
        ]);
    }

    /**
     * Return configured Kelompok 3 (Akreditasi) base URLs.
     *
     * @return array<int, string>
     */
    public static function akreditasiPrefixes(): array
    {
        return self::normalizePrefixes([
            config('services.akreditasi.base_url'),
            'https://akreditasi.fayra.my.id/api/v1',
        ]);
    }

    /**
     * Return all internal API base URLs (Kelompok 2 & Kelompok 3).
     *
     * @return array<int, string>
     */
    public static function internalPrefixes(): array
    {
        return array_values(array_unique(array_merge(
            self::tridharmaPrefixes(),
            self::akreditasiPrefixes(),
        )));
    }

    /**
     * @param  array<int, string>  $hosts
     * @param  array<int, string>  $prefixes
     */
    private static function matchesConfiguredUrl(string $url, array $hosts, array $prefixes): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($trimmed);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        if ($scheme === 'https' && $port === 443 && in_array($host, $hosts, true)) {
            return true;
        }

        foreach ($prefixes as $prefix) {
            $configured = parse_url($prefix);
            if ($configured === false) {
                continue;
            }

            $configuredScheme = strtolower($configured['scheme'] ?? '');
            $configuredPort = $configured['port'] ?? ($configuredScheme === 'https' ? 443 : 80);
            $path = $parts['path'] ?? '/';
            $prefixPath = rtrim($configured['path'] ?? '', '/');
            if ($scheme === $configuredScheme
                && $host === strtolower($configured['host'] ?? '')
                && $port === $configuredPort
                && ($path === $prefixPath || str_starts_with($path, $prefixPath.'/'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $candidates
     * @return array<int, string>
     */
    private static function normalizePrefixes(array $candidates): array
    {
        $prefixes = [];
        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            $trimmed = rtrim(trim($candidate), '/');
            if ($trimmed !== '' && ! in_array($trimmed, $prefixes, true)) {
                $prefixes[] = $trimmed;
            }
        }

        return $prefixes;
    }
}
