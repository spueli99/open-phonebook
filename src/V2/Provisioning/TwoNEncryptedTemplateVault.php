<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use DOMDocument;
use DOMXPath;
use InvalidArgumentException;
use OpenPhonebook\Security\SecretCipher;
use RuntimeException;

/**
 * Private encrypted reference exports for one explicitly registered 2N door.
 * Never map HTTP filenames to paths; only a validated database device ID is used.
 */
final readonly class TwoNEncryptedTemplateVault
{
    public function __construct(
        private string $storageDirectory,
        private string $applicationKey
    ) {
        if (strlen($applicationKey) < 32 || trim($storageDirectory) === '') {
            throw new InvalidArgumentException('Invalid 2N private vault configuration.');
        }
    }

    public function store(string $deviceId, string $deviceName, string $xml): void
    {
        $path = $this->file($deviceId);
        $this->verifyXml($xml, $deviceName);
        $this->ensureDirectory();

        $content = $this->cipher($deviceId)->encrypt($xml);
        $temporary = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';
        $old = umask(0077);

        try {
            $handle = fopen($temporary, 'x');
            if ($handle === false) {
                throw new RuntimeException('Cannot write encrypted template.');
            }
            try {
                if (fwrite($handle, $content) !== strlen($content)) {
                    throw new RuntimeException('Incomplete encrypted template write.');
                }
            } finally {
                fclose($handle);
            }

            chmod($temporary, 0600);
            if (is_link($path) || !rename($temporary, $path)) {
                throw new RuntimeException('Cannot commit encrypted template.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            umask($old);
        }
    }

    public function load(string $deviceId, string $deviceName): string
    {
        $path = $this->file($deviceId);
        if (!is_file($path) || is_link($path) || filesize($path) > 3_000_000) {
            throw new RuntimeException('No safe 2N template stored for this device.');
        }

        $encrypted = file_get_contents($path);
        if (!is_string($encrypted)) {
            throw new RuntimeException('Cannot read encrypted 2N template.');
        }

        $xml = $this->cipher($deviceId)->decrypt($encrypted);
        $this->verifyXml($xml, $deviceName);
        return $xml;
    }

    public function exists(string $deviceId): bool
    {
        $path = $this->file($deviceId);
        return is_file($path) && !is_link($path);
    }

    private function verifyXml(string $xml, string $expectedName): void
    {
        if (
            $expectedName === '' || $xml === '' || strlen($xml) > 2_000_000
            || preg_match('/<!\\s*(?:DOCTYPE|ENTITY)\\b/i', $xml) === 1
        ) {
            throw new InvalidArgumentException('Invalid 2N reference template.');
        }

        $document = new DOMDocument();
        $old = libxml_use_internal_errors(true);
        try {
            if (!$document->loadXML($xml, LIBXML_NONET)) {
                throw new InvalidArgumentException('Malformed 2N XML.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }

        if ($document->documentElement?->tagName !== 'DeviceDatabase') {
            throw new InvalidArgumentException('Unexpected 2N XML structure.');
        }

        $name = (new DOMXPath($document))->evaluate(
            'string(/DeviceDatabase/WebServer/DeviceName)'
        );
        if ($name !== $expectedName) {
            throw new InvalidArgumentException('2N reference does not match the selected device.');
        }
    }

    private function cipher(string $deviceId): SecretCipher
    {
        return new SecretCipher($this->applicationKey, 'open-phonebook/2n/xml/v1/' . $deviceId);
    }

    private function file(string $deviceId): string
    {
        if (preg_match('/^[a-zA-Z0-9-]{8,64}$/D', $deviceId) !== 1) {
            throw new InvalidArgumentException('Invalid 2N device identifier.');
        }

        return rtrim($this->storageDirectory, '/') . '/' . $deviceId . '.enc';
    }

    private function ensureDirectory(): void
    {
        $directory = $this->storageDirectory;

        if (
            is_link($directory)
            || (!is_dir($directory) && !mkdir($directory, 0700, true))
            || !is_dir($directory)
            || !chmod($directory, 0700)
        ) {
            throw new RuntimeException('Cannot initialize private 2N template vault.');
        }
    }
}
