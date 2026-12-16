<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use PDO;
use RuntimeException;

final class SqliteDeviceCatalogRepository implements DeviceCatalogRepositoryInterface
{
    public function __construct(private readonly PDO $database)
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new RuntimeException('This repository requires SQLite.');
        }
    }

    public function addModel(DeviceModel $model): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO v2_device_models
                (id, manufacturer, model, firmware_profile, created_at)
             VALUES (:id, :manufacturer, :model, :firmware_profile, UTC_TIMESTAMP())'
        );
        $statement->execute([
            'id' => $model->id,
            'manufacturer' => $model->manufacturer,
            'model' => $model->model,
            'firmware_profile' => $model->firmwareProfile,
        ]);
    }

    public function findModel(string $id): ?DeviceModel
    {
        $statement = $this->database->prepare(
            'SELECT id, manufacturer, model, firmware_profile
             FROM v2_device_models WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : new DeviceModel(
            (string) $row['id'],
            (string) $row['manufacturer'],
            (string) $row['model'],
            (string) $row['firmware_profile']
        );
    }

    public function allModels(): array
    {
        $statement = $this->database->query(
            'SELECT id, manufacturer, model, firmware_profile
             FROM v2_device_models ORDER BY manufacturer, model, firmware_profile, id'
        );

        if ($statement === false) {
            throw new RuntimeException('Cannot list device models.');
        }

        $models = [];

        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            $models[] = new DeviceModel(
                (string) $row['id'],
                (string) $row['manufacturer'],
                (string) $row['model'],
                (string) $row['firmware_profile']
            );
        }

        return $models;
    }

    public function setCapability(
        string $modelId,
        DeviceCapability $capability,
        CapabilityVerification $verification
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO v2_device_model_capabilities
                (model_id, capability, verification)
             VALUES (:model_id, :capability, :verification)
             ON CONFLICT(model_id, capability) DO UPDATE SET verification = excluded.verification'
        );
        $statement->execute([
            'model_id' => $modelId,
            'capability' => $capability->value,
            'verification' => $verification->value,
        ]);
    }

    public function capabilities(string $modelId): array
    {
        $statement = $this->database->prepare(
            'SELECT capability, verification
             FROM v2_device_model_capabilities
             WHERE model_id = :model_id ORDER BY capability ASC'
        );
        $statement->execute(['model_id' => $modelId]);
        $capabilities = [];

        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            $capabilities[(string) $row['capability']] = CapabilityVerification::from(
                (string) $row['verification']
            );
        }

        return $capabilities;
    }

    public function addDevice(ManagedDevice $device): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO v2_managed_devices
                (id, device_model_id, building_id, unit_id, mac_address, display_name,
                 is_active, lifecycle_status, created_at, updated_at)
             VALUES (:id, :device_model_id, :building_id, :unit_id, :mac_address,
                 :display_name, :is_active, :lifecycle_status, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );
        $statement->execute([
            'id' => $device->identity->deviceId,
            'device_model_id' => $device->deviceModelId,
            'building_id' => $device->buildingId,
            'unit_id' => $device->unitId,
            'mac_address' => $device->identity->macAddress,
            'display_name' => $device->displayName,
            'is_active' => (int) $device->isActive,
            'lifecycle_status' => $device->status->value,
        ]);
    }

    public function changeDeviceStatus(
        string $id,
        DeviceLifecycleStatus $expected,
        DeviceLifecycleStatus $next
    ): bool {
        $statement = $this->database->prepare(
            'UPDATE v2_managed_devices
             SET lifecycle_status = :next_status, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND lifecycle_status = :expected_status'
        );
        $statement->execute([
            'id' => $id,
            'next_status' => $next->value,
            'expected_status' => $expected->value,
        ]);

        return $statement->rowCount() === 1;
    }

    public function allDevices(): array
    {
        $statement = $this->database->query(
            'SELECT d.id, d.device_model_id, d.building_id, d.unit_id, d.mac_address,
                    d.display_name, d.is_active, d.lifecycle_status, m.manufacturer, m.model
             FROM v2_managed_devices d
             INNER JOIN v2_device_models m ON m.id = d.device_model_id
             ORDER BY d.display_name, d.id'
        );

        if ($statement === false) {
            throw new RuntimeException('Cannot list managed devices.');
        }

        $devices = [];

        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            $devices[] = $this->hydrateDevice($row);
        }

        return $devices;
    }

    public function findDevice(string $id): ?ManagedDevice
    {
        $statement = $this->database->prepare(
            'SELECT d.id, d.device_model_id, d.building_id, d.unit_id, d.mac_address,
                    d.display_name, d.is_active, d.lifecycle_status, m.manufacturer, m.model
             FROM v2_managed_devices d
             INNER JOIN v2_device_models m ON m.id = d.device_model_id
             WHERE d.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return $this->hydrateDevice($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrateDevice(array $row): ManagedDevice
    {
        return new ManagedDevice(
            new DeviceIdentity(
                (string) $row['id'],
                (string) $row['manufacturer'],
                (string) $row['model'],
                (string) $row['mac_address']
            ),
            (string) $row['device_model_id'],
            $row['unit_id'] === null ? null : (int) $row['unit_id'],
            (string) $row['display_name'],
            (bool) $row['is_active'],
            $row['building_id'] === null ? null : (int) $row['building_id'],
            DeviceLifecycleStatus::from((string) $row['lifecycle_status'])
        );
    }
}
