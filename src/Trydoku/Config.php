<?php

declare(strict_types=1);

namespace Trydoku;

/**
 * Immutable configuration for the TRYDOKU API client.
 */
final class Config
{
    public const DEFAULT_BASE_URL = 'https://www.trydoku.com/api/v1';

    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    /**
     * @param string $apiToken Personal access token from Account Settings → API Keys
     * @param string $baseUrl Absolute HTTPS API root, including the `/v1` prefix; no credentials, query, or fragment
     * @param bool $allowInsecureLocalHttp Allow plain HTTP for `localhost`, `127.0.0.1`, or `[::1]` only
     *
     * @throws \InvalidArgumentException If the token is empty or the base URL is not allowed
     */
    public function __construct(
        public readonly string $apiToken,
        public readonly string $baseUrl = self::DEFAULT_BASE_URL,
        public readonly bool $allowInsecureLocalHttp = false,
    ) {
        if (trim($this->apiToken) === '') {
            throw new \InvalidArgumentException('API token must not be empty.');
        }

        self::validateBaseUrl($this->baseUrl, $this->allowInsecureLocalHttp);
    }

    private static function validateBaseUrl(string $baseUrl, bool $allowInsecureLocalHttp): void
    {
        if (preg_match('/[\x00-\x20\x7F]/', $baseUrl) === 1 || !preg_match('#^([A-Za-z][A-Za-z0-9+.-]*)://#', $baseUrl, $match)) {
            throw new \InvalidArgumentException('Base URL must be an absolute URL without whitespace or control characters.');
        }

        $parts = parse_url($baseUrl);
        if ($parts === false || !isset($parts['host']) || $parts['host'] === '') {
            throw new \InvalidArgumentException('Base URL must be an absolute URL with a host.');
        }

        if (isset($parts['user']) || isset($parts['pass']) || str_contains($baseUrl, '@')) {
            throw new \InvalidArgumentException('Base URL must not contain credentials.');
        }

        if (str_contains($baseUrl, '?') || str_contains($baseUrl, '#')) {
            throw new \InvalidArgumentException('Base URL must not contain a query string or fragment.');
        }

        $scheme = strtolower($match[1]);
        if ($scheme === 'https') {
            return;
        }

        if ($scheme === 'http' && $allowInsecureLocalHttp && in_array(strtolower($parts['host']), self::LOCAL_HOSTS, true)) {
            return;
        }

        throw new \InvalidArgumentException(
            $scheme === 'http'
                ? 'Base URL must use HTTPS. Plain HTTP is allowed only for localhost with allowInsecureLocalHttp enabled.'
                : 'Base URL must use HTTPS.',
        );
    }
}
