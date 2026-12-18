<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use JsonException;
use PDO;
use RuntimeException;
use Throwable;

final readonly class MariaDbProvisioningRepository implements ProvisioningRepositoryInterface
{
    public function __construct(private PDO $database)
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('MariaDB/MySQL connection required.');
        }
    }

    public function replaceDeviceCredential(string $deviceId, string $passwordHash): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO im_provisioning_credentials (device_id, password_hash, updated_at)
             VALUES (:device_id, :password_hash, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                password_hash = :replacement_hash,
                updated_at = UTC_TIMESTAMP()'
        );
        $statement->execute([
            'device_id' => $deviceId,
            'password_hash' => $passwordHash,
            'replacement_hash' => $passwordHash,
        ]);
    }

    public function credentialHash(string $deviceId): ?string
    {
        $statement = $this->database->prepare(
            'SELECT password_hash FROM im_provisioning_credentials
             WHERE device_id = :device_id LIMIT 1'
        );
        $statement->execute(['device_id' => $deviceId]);
        $result = $statement->fetchColumn();

        return is_string($result) ? $result : null;
    }

    public function revokeDeviceCredential(string $deviceId): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM im_provisioning_credentials WHERE device_id = :device_id'
        );
        $statement->execute(['device_id' => $deviceId]);
    }

    public function publishProfile(ProvisioningProfile $profile): void
    {
        try {
            $settingsJson = json_encode($profile->settings, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Invalid provisioning profile.', 0, $exception);
        }

        $this->database->beginTransaction();

        try {
            $insert = $this->database->prepare(
                'INSERT INTO im_provisioning_profiles
                    (device_id, revision, settings_json, created_at)
                 VALUES (:device_id, :revision, :settings_json, UTC_TIMESTAMP())'
            );
            $insert->execute([
                'device_id' => $profile->deviceId,
                'revision' => $profile->revision,
                'settings_json' => $settingsJson,
            ]);

            $current = $this->database->prepare(
                'INSERT INTO im_provisioning_assignments (device_id, revision)
                 VALUES (:device_id, :revision)
                 ON DUPLICATE KEY UPDATE revision = :replacement_revision'
            );
            $current->execute([
                'device_id' => $profile->deviceId,
                'revision' => $profile->revision,
                'replacement_revision' => $profile->revision,
            ]);

            $this->database->commit();
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function currentProfile(string $deviceId): ?ProvisioningProfile
    {
        $statement = $this->database->prepare(
            'SELECT p.device_id, p.revision, p.settings_json
             FROM im_provisioning_assignments a
             INNER JOIN im_provisioning_profiles p
                 ON p.device_id = a.device_id AND p.revision = a.revision
             WHERE a.device_id = :device_id LIMIT 1'
        );
        $statement->execute(['device_id' => $deviceId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        /** @var array<string, bool|int|string> $settings */
        $settings = json_decode((string) $row['settings_json'], true, 512, JSON_THROW_ON_ERROR);

        return new ProvisioningProfile(
            (string) $row['device_id'],
            (string) $row['revision'],
            $settings
        );
    }
}
