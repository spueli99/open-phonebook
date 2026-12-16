<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

final class BasicDeviceCredentials
{
    /**
     * @param array<string, mixed> $server
     * @return array{username: string, password: string}|null
     */
    public static function read(array $server): ?array
    {
        $user = $server['PHP_AUTH_USER'] ?? null;
        $password = $server['PHP_AUTH_PW'] ?? null;

        if (is_string($user) && is_string($password)) {
            return self::validated($user, $password);
        }

        $header = $server['HTTP_AUTHORIZATION']
            ?? $server['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        if (!is_string($header) || preg_match('/^Basic ([A-Za-z0-9+\/=]+)$/D', $header, $match) !== 1) {
            return null;
        }

        $raw = base64_decode($match[1], true);

        if ($raw === false || strlen($raw) > 512 || !str_contains($raw, ':')) {
            return null;
        }

        [$user, $password] = explode(':', $raw, 2);

        return self::validated($user, $password);
    }

    /**
     * @return array{username: string, password: string}|null
     */
    private static function validated(string $user, string $password): ?array
    {
        if (
            preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $user) !== 1
            || $password === ''
            || strlen($password) > 256
        ) {
            return null;
        }

        return ['username' => $user, 'password' => $password];
    }

    private function __construct()
    {
    }
}
