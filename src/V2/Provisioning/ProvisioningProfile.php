<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;

final readonly class ProvisioningProfile
{
    /** @var array<string, bool|int|string> */
    public array $settings;

    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        public string $deviceId,
        public string $revision,
        array $settings
    ) {
        if (trim($deviceId) === '' || preg_match('/^[a-zA-Z0-9._-]{1,64}$/D', $revision) !== 1) {
            throw new InvalidArgumentException('Invalid device or profile revision.');
        }

        if (count($settings) > 64) {
            throw new InvalidArgumentException('Too many provisioning settings.');
        }

        $validated = [];

        foreach ($settings as $key => $value) {
            if (
                preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) !== 1
                || preg_match('/password|secret|token|credential|auth|private_key/i', $key) === 1
                || (!is_string($value) && !is_int($value) && !is_bool($value))
                || (is_string($value) && (strlen($value) > 1024 || str_contains($value, "\0")))
            ) {
                throw new InvalidArgumentException('Invalid or secret-bearing provisioning setting.');
            }

            $validated[$key] = $value;
        }

        $this->settings = $validated;
    }
}
