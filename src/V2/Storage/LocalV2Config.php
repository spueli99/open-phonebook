<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use RuntimeException;

/**
 * Independent local v0.2 configuration, never the legacy config/local.php.
 */
final readonly class LocalV2Config
{
    /** @param array<string, mixed> $values */
    private function __construct(private array $values)
    {
    }

    public static function load(string $root): self
    {
        $path = $root . '/config/intercom-manager.php';

        if (!is_file($path) || is_link($path)) {
            throw new RuntimeException('Local v0.2 configuration is missing.');
        }

        $data = require $path;

        if (!is_array($data)) {
            throw new RuntimeException('Invalid local v0.2 configuration.');
        }

        return new self($data);
    }

    public function driver(): string
    {
        $driver = $this->values['driver'] ?? null;

        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new RuntimeException('Unsupported local v0.2 database driver.');
        }

        return $driver;
    }

    /**
     * Off until the physical 2N and network restrictions have been tested.
     */
    public function twoNProvisioningEnabled(): bool
    {
        return ($this->values['two_n_provisioning_enabled'] ?? false) === true;
    }

    /**
     * Basic authentication over plain HTTP requires a deliberate deployment decision.
     */
    public function twoNAllowHttp(): bool
    {
        return ($this->values['two_n_allow_http'] ?? false) === true;
    }

    public function key(): string
    {
        $key = $this->values['key'] ?? null;

        if (!is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('Invalid local v0.2 application key.');
        }

        return $key;
    }

    /** @return array<string, mixed> */
    public function database(): array
    {
        $config = $this->values['database'] ?? null;

        if (!is_array($config)) {
            throw new RuntimeException('Missing local v0.2 database settings.');
        }

        return $config;
    }
}
