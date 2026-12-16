<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use RuntimeException;

/**
 * Offline comparison of two text-based Fanvil provisioning exports.
 * Only normalized parameter keys and change categories are returned.
 * Does not accept XML or synthesize undocumented firmware settings.
 */
final class FanvilCfgExportDiff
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
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($keys, SORT_STRING);
        $result = [];

        foreach ($keys as $key) {
            if (!isset($old[$key])) {
                $result[] = ['key' => $key, 'change' => 'added'];
            } elseif (!isset($new[$key])) {
                $result[] = ['key' => $key, 'change' => 'removed'];
            } elseif (!hash_equals($old[$key], $new[$key])) {
                $result[] = ['key' => $key, 'change' => 'changed'];
            }

            if (count($result) > self::MAX_CHANGES) {
                throw new RuntimeException('Fanvil CFG export contains too many changes.');
            }
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function index(string $content): array
    {
        if (
            $content === '' || strlen($content) > self::MAX_BYTES
            || str_contains($content, "\0")
            || !mb_check_encoding($content, 'UTF-8')
        ) {
            throw new InvalidArgumentException('Unsupported Fanvil CFG size or encoding.');
        }

        $lines = preg_split('/\r\n|\n|\r/', $content);

        if ($lines === false || count($lines) > self::MAX_LINES) {
            throw new InvalidArgumentException('Fanvil CFG line limit exceeded.');
        }

        $values = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if (
                $trimmed === '' || str_starts_with($trimmed, '#')
                || str_starts_with($trimmed, ';')
            ) {
                continue;
            }

            if (preg_match('/^([a-zA-Z][a-zA-Z0-9._-]{0,127})\s*=\s*(.*)$/D', $trimmed, $match) !== 1) {
                throw new InvalidArgumentException('Unknown Fanvil CFG syntax; an export sample is needed.');
            }

            $key = $match[1];

            if (isset($values[$key])) {
                throw new InvalidArgumentException('Duplicate Fanvil CFG key.');
            }

            // Do not store values after indexing and never include them in output.
            $values[$key] = hash('sha256', $match[2]);
        }

        if ($values === []) {
            throw new InvalidArgumentException('No recognized Fanvil CFG parameters.');
        }

        return $values;
    }
}
