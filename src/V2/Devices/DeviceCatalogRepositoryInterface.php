<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

interface DeviceCatalogRepositoryInterface
{
    public function addModel(DeviceModel $model): void;

    public function findModel(string $id): ?DeviceModel;

    /**
     * @return list<DeviceModel>
     */
    public function allModels(): array;

    public function setCapability(
        string $modelId,
        DeviceCapability $capability,
        CapabilityVerification $verification
    ): void;

    /**
     * @return array<string, CapabilityVerification>
     */
    public function capabilities(string $modelId): array;

    public function addDevice(ManagedDevice $device): void;

    public function findDevice(string $id): ?ManagedDevice;

    /**
     * @return list<ManagedDevice>
     */
    public function allDevices(): array;

    public function changeDeviceStatus(
        string $id,
        DeviceLifecycleStatus $expected,
        DeviceLifecycleStatus $next
    ): bool;
}
