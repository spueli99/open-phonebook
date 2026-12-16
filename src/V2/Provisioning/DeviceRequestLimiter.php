<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use PDO;

final readonly class DeviceRequestLimiter
{
    private const LOCK_SECONDS = 900;

    public function __construct(private PDO $database, private string $key)
    {
        if (strlen($key) < 32) {
            throw new InvalidArgumentException('Invalid provisioning limiter key.');
        }
    }

    public function isBlocked(string $ip): bool
    {
        $statement = $this->database->prepare(
            'SELECT locked_until FROM v2_device_request_failures WHERE ip_hash = :ip_hash'
        );
        $statement->execute(['ip_hash' => $this->keyFor($ip)]);
        $time = $statement->fetchColumn();

        return $time !== false && (int) $time > time();
    }

    public function fail(string $ip): void
    {
        $now = time();
        $parameters = [
            'ip_hash' => $this->keyFor($ip),
            'started' => $now,
            'window' => $now - self::LOCK_SECONDS,
            'window2' => $now - self::LOCK_SECONDS,
            'started2' => $now,
            'window3' => $now - self::LOCK_SECONDS,
            'locked' => $now + self::LOCK_SECONDS,
        ];

        if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $sql = 'INSERT INTO v2_device_request_failures
                (ip_hash, attempts, first_attempt_at, locked_until)
                VALUES (:ip_hash, 1, :started, 0)
                ON CONFLICT(ip_hash) DO UPDATE SET
                    locked_until = CASE
                        WHEN first_attempt_at >= :window3 AND attempts >= 4
                        THEN :locked ELSE 0 END,
                    attempts = CASE WHEN first_attempt_at < :window
                        THEN 1 ELSE attempts + 1 END,
                    first_attempt_at = CASE WHEN first_attempt_at < :window2
                        THEN :started2 ELSE first_attempt_at END';
        } else {
            $sql = 'INSERT INTO v2_device_request_failures
                (ip_hash, attempts, first_attempt_at, locked_until)
                VALUES (:ip_hash, 1, :started, 0)
                ON DUPLICATE KEY UPDATE
                    locked_until = IF(first_attempt_at >= :window3 AND attempts >= 4,
                        :locked, 0),
                    attempts = IF(first_attempt_at < :window, 1, attempts + 1),
                    first_attempt_at = IF(first_attempt_at < :window2,
                        :started2, first_attempt_at)';
        }

        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);
    }

    public function clear(string $ip): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM v2_device_request_failures WHERE ip_hash = :ip_hash'
        );
        $statement->execute(['ip_hash' => $this->keyFor($ip)]);
    }

    private function keyFor(string $ip): string
    {
        return hash_hmac('sha256', 'device:' . $ip, $this->key);
    }
}
