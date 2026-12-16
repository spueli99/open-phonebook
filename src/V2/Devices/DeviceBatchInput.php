<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use InvalidArgumentException;

/**
 * Parses administrator-pasted semicolon-separated inventory, not device requests.
 */
final class DeviceBatchInput
{
    /**
     * @return list<array{unit_code: string, mac_address: string, display_name: string}>
     */
    public static function parse(string $text): array
    {
        if ($text === '' || strlen($text) > 24576 || str_contains($text, "\0")) {
            throw new InvalidArgumentException('Invalid batch size.');
        }

        $lines = preg_split('/\r\n|\n|\r/', trim($text));

        if ($lines === false || $lines === [] || count($lines) > 100) {
            throw new InvalidArgumentException('Invalid number of batch entries.');
        }

        $entries = [];
        $seen = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                throw new InvalidArgumentException('Empty lines are not allowed.');
            }

            $separator = str_contains($line, "\t") ? "\t" : ';';
            $parts = str_getcsv($line, $separator, '"', '');

            if (count($parts) !== 3) {
                throw new InvalidArgumentException('Each row needs three columns.');
            }

            if (!is_string($parts[0]) || !is_string($parts[1]) || !is_string($parts[2])) {
                throw new InvalidArgumentException('Null fields are not allowed.');
            }

            $unitCode = trim($parts[0]);
            $mac = strtolower(str_replace([':', '-'], '', trim($parts[1])));
            $name = trim($parts[2]);

            if (
                preg_match('/^[A-Za-z0-9._-]{1,32}$/D', $unitCode) !== 1
                || preg_match('/^[0-9a-f]{12}$/D', $mac) !== 1
                || $name === ''
                || mb_strlen($name) > 160
                || preg_match('/[\x00-\x1f\x7f]/', $name) === 1
                || isset($seen[$mac])
            ) {
                throw new InvalidArgumentException('Invalid or duplicate device batch entry.');
            }

            $seen[$mac] = true;
            $entries[] = [
                'unit_code' => $unitCode,
                'mac_address' => $mac,
                'display_name' => $name,
            ];
        }

        return $entries;
    }

    private function __construct()
    {
    }
}
