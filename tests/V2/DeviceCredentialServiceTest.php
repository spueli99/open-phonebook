<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\ProvisioningArtifact;
use OpenPhonebook\V2\Provisioning\ProvisioningDeliveryService;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
use OpenPhonebook\V2\Provisioning\ProvisioningRepositoryInterface;
use OpenPhonebook\V2\Provisioning\ProvisioningRequest;
use OpenPhonebook\V2\Provisioning\ProvisioningTransportPolicy;
use OpenPhonebook\V2\Provisioning\VendorProvisioningAdapterInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DeviceCredentialServiceTest extends TestCase
{
    public function testIssuesAndVerifiesOnlyApprovedDeviceCredentials(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $provisioning = $this->createMock(ProvisioningRepositoryInterface::class);
        $devices->method('findDevice')->willReturn($this->device(DeviceLifecycleStatus::Approved));

        $savedHash = null;
        $provisioning->method('replaceDeviceCredential')->willReturnCallback(
            static function (string $id, string $hash) use (&$savedHash): void {
                self::assertSame('device-01', $id);
                $savedHash = $hash;
            }
        );
        $provisioning->method('credentialHash')->willReturnCallback(
            static function (string $id) use (&$savedHash): ?string {
                self::assertSame('device-01', $id);

                return $savedHash;
            }
        );

        $service = new DeviceCredentialService($provisioning, $devices);
        $issued = $service->issue('device-01');

        self::assertSame('device-01', $issued->username);
        self::assertNotSame($issued->password, $savedHash);
        self::assertTrue($service->authenticate('device-01', $issued->password));
        self::assertFalse($service->authenticate('device-01', 'incorrect'));
    }

    public function testRejectsSuspendedDevicesEvenWithAStoredHash(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $provisioning = $this->createMock(ProvisioningRepositoryInterface::class);
        $devices->method('findDevice')->willReturn($this->device(DeviceLifecycleStatus::Suspended));
        $provisioning->method('credentialHash')->willReturn(password_hash('secret', PASSWORD_DEFAULT));

        $service = new DeviceCredentialService($provisioning, $devices);

        self::assertFalse($service->authenticate('device-01', 'secret'));
        $this->expectException(RuntimeException::class);
        $service->issue('device-01');
    }

    public function testDeliveryUsesHttpOnlyWhenExplicitlyEnabled(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $provisioning = $this->createMock(ProvisioningRepositoryInterface::class);
        $devices->method('findDevice')->willReturn($this->device(DeviceLifecycleStatus::Approved));
        $provisioning->method('credentialHash')->willReturn(password_hash('secret', PASSWORD_DEFAULT));
        $provisioning->method('currentProfile')->willReturn(
            new ProvisioningProfile('device-01', 'r1', ['display_name' => 'WE08'])
        );

        $adapter = new class implements VendorProvisioningAdapterInterface {
            public function supports(DeviceIdentity $device): bool
            {
                return $device->manufacturer === 'Fanvil';
            }

            public function render(
                DeviceIdentity $device,
                ProvisioningRequest $request,
                array $settings
            ): ProvisioningArtifact {
                return new ProvisioningArtifact(
                    (string) $settings['display_name'],
                    'text/plain',
                    $request->profileRevision
                );
            }
        };

        $credentials = new DeviceCredentialService($provisioning, $devices);
        $strict = new ProvisioningDeliveryService(
            $credentials,
            $devices,
            $provisioning,
            new ProvisioningTransportPolicy(),
            [$adapter]
        );

        $this->expectException(RuntimeException::class);
        $strict->fetch('device-01', 'secret', 'http://phonebook.local/provision/');
    }

    public function testAuthorizedDeliverySelectsAdapter(): void
    {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $provisioning = $this->createMock(ProvisioningRepositoryInterface::class);
        $devices->method('findDevice')->willReturn($this->device(DeviceLifecycleStatus::Approved));
        $provisioning->method('credentialHash')->willReturn(password_hash('secret', PASSWORD_DEFAULT));
        $provisioning->method('currentProfile')->willReturn(
            new ProvisioningProfile('device-01', 'r2', ['display_name' => 'WE08'])
        );

        $adapter = new class implements VendorProvisioningAdapterInterface {
            public function supports(DeviceIdentity $device): bool
            {
                return $device->manufacturer === 'Fanvil';
            }

            public function render(
                DeviceIdentity $device,
                ProvisioningRequest $request,
                array $settings
            ): ProvisioningArtifact {
                return new ProvisioningArtifact(
                    (string) $settings['display_name'],
                    'text/plain',
                    $request->profileRevision
                );
            }
        };

        $service = new ProvisioningDeliveryService(
            new DeviceCredentialService($provisioning, $devices),
            $devices,
            $provisioning,
            new ProvisioningTransportPolicy(true),
            [$adapter]
        );

        $result = $service->fetch('device-01', 'secret', 'http://phonebook.local/provision/');

        self::assertSame('WE08', $result->content);
        self::assertSame('r2', $result->configurationRevision);
    }

    private function device(DeviceLifecycleStatus $status): ManagedDevice
    {
        return new ManagedDevice(
            new DeviceIdentity('device-01', 'Fanvil', 'i56A', 'aa:bb:cc:dd:ee:ff'),
            'model-01',
            8,
            'WE08',
            true,
            5,
            $status
        );
    }
}
