<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use RuntimeException;

/**
 * Read-only offline Yealink CFG diff. Accepts line-based key=value exports.
 * Only returns changed keys and change kinds; never returns actual values.
 */
final class YealinkT54wCfgExportDiff
{
    private const MAX_BYTES = 262144;
    private const MAX_LINES = 10000;
    private const MAX_CHANGES = 2000;

    /**
     * @return list<array{key: string, change: string}>
     */
    public function compare(string $before, string $after): array
    {
        $old = $this->index($before);
        $new = $this->index($after);
        $names = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($names, SORT_STRING);
        $changes = [];

        foreach ($names as $name) {
            if (!array_key_exists($name, $old)) {
                $changes[] = ['key' => $name, 'change' => 'added'];
            } elseif (!array_key_exists($name, $new)) {
                $changes[] = ['key' => $name, 'change' => 'removed'];
            } elseif (!hash_equals($old[$name], $new[$name])) {
                $changes[] = ['key' => $name, 'change' => 'changed'];
            }

            if (count($changes) > self::MAX_CHANGES) {
                throw new RuntimeException('Too many Yealink configuration changes.');
            }
        }

        return $changes;
    }

    /**
     * @return array<string, string>
     */
    private function index(string $source): array
    {
        if (
            $source === '' || strlen($source) > self::MAX_BYTES
            || str_contains($source, "\0")
            || !mb_check_encoding($source, 'UTF-8')
        ) {
            throw new InvalidArgumentException('Invalid Yealink CFG size or encoding.');
        }

        $lines = preg_split('/\r\n|\n|\r/', $source);

        if ($lines === false || count($lines) > self::MAX_LINES) {
            throw new InvalidArgumentException('Yealink CFG line limit exceeded.');
        }

        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                continue;
            }

            if (preg_match('/^([A-Za-z][A-Za-z0-9._-]{0,127})\s*=\s*(.*)$/D', $line, $match) !== 1) {
                throw new InvalidArgumentException('Unsupported Yealink CFG format.');
            }

            if (array_key_exists($match[1], $result)) {
                throw new InvalidArgumentException('Duplicate Yealink CFG parameter.');
            }

            $result[$match[1]] = hash('sha256', $match[2]);
        }

        if ($result === []) {
            throw new InvalidArgumentException('No Yealink CFG parameters.');
        }

        return $result;
    }
}
