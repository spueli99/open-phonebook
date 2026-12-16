<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use DOMDocument;
use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;

/**
 * Offline intake screen for manufacturer-exported configuration samples.
 *
 * A passing screen does NOT prove absence of secrets, schema validity,
 * safe provisioning or firmware compatibility.
 */
final class VendorFixtureInspector
{
    private const MAX_BYTES = 262144;

    public function inspect(
        DeviceIdentity $device,
        string $firmware,
        string $content
    ): VendorFixtureInspection {
        if (
            preg_match('/^[A-Za-z0-9._-]{1,80}$/D', $firmware) !== 1
            || $content === ''
            || strlen($content) > self::MAX_BYTES
            || str_contains($content, "\0")
        ) {
            throw new InvalidArgumentException('Invalid fixture or firmware identifier.');
        }

        if ($device->manufacturer === '2N' && $device->model === 'IP Verso 2.0') {
            $this->checkXml($content);
        } elseif (
            $device->manufacturer === 'Fanvil'
            && in_array($device->model, ['i56A', 'i506W', 'i501'], true)
        ) {
            $this->checkFanvilFixture($content);
        } else {
            throw new InvalidArgumentException('Fixture model is not supported.');
        }

        return new VendorFixtureInspection(
            $device->manufacturer,
            $device->model,
            $firmware,
            hash('sha256', $content),
            strlen($content)
        );
    }

    private function checkXml(string $content): void
    {
        if (
            preg_match('/<!\\s*(?:DOCTYPE|ENTITY)\\b/i', $content) === 1
            || preg_match('/\\b(?:password|passwd|secret|token|credential|private.?key|api.?key)\\b/i', $content) === 1
        ) {
            throw new InvalidArgumentException('Potential XML secret or external entity.');
        }

        $old = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument();

            if (!$document->loadXML($content, LIBXML_NONET)) {
                throw new InvalidArgumentException('XML fixture is not well formed.');
            }

            if ($document->doctype !== null || $document->documentElement === null) {
                throw new InvalidArgumentException('XML fixture must have a safe root.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }

    private function checkFanvilFixture(string $content): void
    {
        if (
            !mb_check_encoding($content, 'UTF-8')
            || preg_match('/\\b(?:password|passwd|secret|token|credential|private.?key|api.?key)\\b/i', $content) === 1
        ) {
            throw new InvalidArgumentException('Potential Fanvil fixture secret or invalid text.');
        }

        if (str_starts_with(ltrim($content), '<?xml')) {
            $this->checkXml($content);

            return;
        }

        if (
            preg_match('/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]/', $content) === 1
            || !str_contains($content, "\n")
        ) {
            throw new InvalidArgumentException('Unrecognized or unsafe Fanvil text fixture.');
        }

        // Intentionally do not interpret or generate a vendor-specific CFG schema.
        // Official firmware-matched exported fixtures are still required.
    }
}
