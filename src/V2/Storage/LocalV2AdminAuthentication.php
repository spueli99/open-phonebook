<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Local-only SQLite administrator authentication, independent of v0.1 users.
 * Callers must also require HTTPS, CSRF, secure cookies and an appliance profile.
 */
final readonly class LocalV2AdminAuthentication
{
    private const LOCK_SECONDS = 900;
    private const MAX_ATTEMPTS = 5;

    public function __construct(private PDO $database, private string $applicationKey)
    {
        if (
            !in_array($database->getAttribute(PDO::ATTR_DRIVER_NAME), ['sqlite', 'mysql'], true)
            || strlen($applicationKey) < 32
        ) {
            throw new InvalidArgumentException('Local v0.2 authentication configuration is invalid.');
        }
    }

    public function createInitialAdmin(string $username, string $password): void
    {
        if (
            preg_match('/^[a-zA-Z][a-zA-Z0-9._-]{2,63}$/D', $username) !== 1
            || strlen($password) < 16 || strlen($password) > 1024
        ) {
            throw new InvalidArgumentException('Administrator name or password is invalid.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->database->exec('BEGIN IMMEDIATE');
        } else {
            $this->database->beginTransaction();
        }

        try {
            $count = $this->database->query('SELECT COUNT(*) FROM v2_local_admins');

            if ($count === false || (int) $count->fetchColumn() !== 0) {
                throw new RuntimeException('An administrator already exists.');
            }

            $statement = $this->database->prepare(
                'INSERT INTO v2_local_admins
                    (username, password_hash, created_at, updated_at)
                 VALUES (:username, :password_hash, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $statement->execute(['username' => $username, 'password_hash' => $hash]);
            $this->database->commit();
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    /**
     * @return array{id: int, epoch: int}|null
     */
    public function authenticate(string $username, string $password, string $remoteIp): ?array
    {
        $ipHash = hash_hmac('sha256', $remoteIp, $this->applicationKey);
        $now = time();
        $check = $this->database->prepare(
            'SELECT locked_until FROM v2_admin_login_failures WHERE ip_hash = :ip_hash'
        );
        $check->execute(['ip_hash' => $ipHash]);
        $lockedUntil = $check->fetchColumn();

        if ($lockedUntil !== false && (int) $lockedUntil > $now) {
            return null;
        }

        $statement = $this->database->prepare(
            'SELECT id, password_hash, session_epoch FROM v2_local_admins
             WHERE username = :username AND is_active = 1 LIMIT 1'
        );
        $statement->execute(['username' => $username]);
        $account = $statement->fetch(PDO::FETCH_ASSOC);
        $storedHash = $account === false
            ? '$2y$10$urxw7A/fd6za4erSUGBdnOI4q/t.6agG5r77quW.wvKEM6GSq2BP2'
            : (string) $account['password_hash'];

        if ($password !== '' && password_verify($password, $storedHash) && $account !== false) {
            $delete = $this->database->prepare(
                'DELETE FROM v2_admin_login_failures WHERE ip_hash = :ip_hash'
            );
            $delete->execute(['ip_hash' => $ipHash]);

            return ['id' => (int) $account['id'], 'epoch' => (int) $account['session_epoch']];
        }

        $failureSql = 'INSERT INTO v2_admin_login_failures
                (ip_hash, attempts, first_attempt_at, locked_until)
             VALUES (:ip_hash, 1, :started_at, 0)
             ON DUPLICATE KEY UPDATE
                 attempts = IF(first_attempt_at < :window_start,
                     1, attempts + 1),
                 locked_until = IF(first_attempt_at >= :window_start3 AND attempts >= 4,
                     :lock_time, 0),
                 first_attempt_at = IF(first_attempt_at < :window_start2,
                     :started_at2, first_attempt_at)';

        $sqliteSql = 'INSERT INTO v2_admin_login_failures
                (ip_hash, attempts, first_attempt_at, locked_until)
             VALUES (:ip_hash, 1, :started_at, 0)
             ON CONFLICT(ip_hash) DO UPDATE SET
                 attempts = CASE WHEN first_attempt_at < :window_start
                     THEN 1 ELSE attempts + 1 END,
                 first_attempt_at = CASE WHEN first_attempt_at < :window_start2
                     THEN :started_at2 ELSE first_attempt_at END,
                 locked_until = CASE
                     WHEN first_attempt_at >= :window_start3 AND attempts >= 4
                     THEN :lock_time ELSE 0 END';

        $failure = $this->database->prepare(
            $this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
                ? $sqliteSql : $failureSql
        );
        $failure->execute([
            'ip_hash' => $ipHash,
            'started_at' => $now,
            'window_start' => $now - self::LOCK_SECONDS,
            'window_start2' => $now - self::LOCK_SECONDS,
            'started_at2' => $now,
            'window_start3' => $now - self::LOCK_SECONDS,
            'lock_time' => $now + self::LOCK_SECONDS,
        ]);

        return null;
    }

    public function sessionValid(int $adminId, int $epoch): bool
    {
        if ($adminId < 1 || $epoch < 1) {
            return false;
        }

        $statement = $this->database->prepare(
            'SELECT session_epoch FROM v2_local_admins WHERE id = :id AND is_active = 1'
        );
        $statement->execute(['id' => $adminId]);
        $stored = $statement->fetchColumn();

        return $stored !== false && (int) $stored === $epoch;
    }
}
