<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use PDO;
use RuntimeException;

/**
 * One door/SIP/DTMF profile per building. The per-building door code is
 * encrypted at rest; never include it in model-wide provisioning profiles.
 */
final readonly class BuildingDoorProfileRepository
{
    private string $encryptionKey;

    public function __construct(private PDO $database, string $applicationKey)
    {
        if (strlen($applicationKey) < 32) {
            throw new InvalidArgumentException('Application key is required.');
        }

        $this->encryptionKey = hash('sha256', 'weg-door-profile-v1:' . $applicationKey, true);
    }

    public function save(int $buildingId, string $sipUri, string $dtmfCode): void
    {
        if (
            $buildingId < 1
            || preg_match('/^[0-9]{4,12}$/D', $dtmfCode) !== 1
        ) {
            throw new InvalidArgumentException('A numeric door code with 4-12 digits is required.');
        }

        $uri = (new DirectSipDestination($sipUri))->uri;
        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt(
            $dtmfCode,
            'aes-256-gcm',
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            'building:' . $buildingId
        );

        if (!is_string($cipher)) {
            throw new RuntimeException('Door code encryption failed.');
        }

        $sealed = base64_encode($nonce . $tag . $cipher);
        $driver = $this->database->getAttribute(PDO::ATTR_DRIVER_NAME);
        $query = $driver === 'sqlite'
            ? 'INSERT INTO v2_building_door_profiles (building_id, sip_uri, encrypted_dtmf)
               VALUES (:building_id, :sip_uri, :encrypted_dtmf)
               ON CONFLICT(building_id) DO UPDATE SET
               sip_uri = excluded.sip_uri, encrypted_dtmf = excluded.encrypted_dtmf'
            : 'INSERT INTO v2_building_door_profiles (building_id, sip_uri, encrypted_dtmf)
               VALUES (:building_id, :sip_uri, :encrypted_dtmf)
               ON DUPLICATE KEY UPDATE sip_uri = VALUES(sip_uri),
               encrypted_dtmf = VALUES(encrypted_dtmf)';
        $statement = $this->database->prepare($query);
        $statement->execute([
            'building_id' => $buildingId,
            'sip_uri' => $uri,
            'encrypted_dtmf' => $sealed,
        ]);
    }

    /** @return array{sip_uri: string, dtmf_code: string}|null */
    public function forBuilding(int $buildingId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT sip_uri, encrypted_dtmf FROM v2_building_door_profiles
             WHERE building_id = :building_id'
        );
        $statement->execute(['building_id' => $buildingId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $sealed = base64_decode((string) $row['encrypted_dtmf'], true);

        if (!is_string($sealed) || strlen($sealed) < 29) {
            throw new RuntimeException('Invalid encrypted building door profile.');
        }

        $code = openssl_decrypt(
            substr($sealed, 28),
            'aes-256-gcm',
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            substr($sealed, 0, 12),
            substr($sealed, 12, 16),
            'building:' . $buildingId
        );

        if (!is_string($code) || preg_match('/^[0-9]{4,12}$/D', $code) !== 1) {
            throw new RuntimeException('Building door profile cannot be decrypted.');
        }

        return ['sip_uri' => (new DirectSipDestination((string) $row['sip_uri']))->uri, 'dtmf_code' => $code];
    }

    public function configured(int $buildingId): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1 FROM v2_building_door_profiles WHERE building_id = :building_id'
        );
        $statement->execute(['building_id' => $buildingId]);

        return $statement->fetchColumn() !== false;
    }
}
