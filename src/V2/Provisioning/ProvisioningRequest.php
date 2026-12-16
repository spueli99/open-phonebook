<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;

final readonly class ProvisioningRequest
{
    public Transport $transport;

    public function __construct(
        public string $deviceId,
        public string $profileRevision,
        string $serverUrl
    ) {
        if ($deviceId === '' || $profileRevision === '') {
            throw new InvalidArgumentException('Device and profile revision are required.');
        }

        $scheme = parse_url($serverUrl, PHP_URL_SCHEME);

        $this->transport = match (strtolower(is_string($scheme) ? $scheme : '')) {
            'http' => Transport::Http,
            'https' => Transport::Https,
            default => throw new InvalidArgumentException('Provisioning URL must use HTTP or HTTPS.'),
        };

        if (
            filter_var($serverUrl, FILTER_VALIDATE_URL) === false
            || parse_url($serverUrl, PHP_URL_USER) !== null
            || parse_url($serverUrl, PHP_URL_PASS) !== null
            || parse_url($serverUrl, PHP_URL_FRAGMENT) !== null
        ) {
            throw new InvalidArgumentException('Invalid provisioning URL or embedded credentials.');
        }
    }
}
