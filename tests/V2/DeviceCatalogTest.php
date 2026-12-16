<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use PHPUnit\Framework\TestCase;

final class DeviceCatalogTest extends TestCase
{
    public function testArbitraryManufacturerAndModelAreAllowed(): void
    {
        $model = new DeviceModel('model-01', 'New Vendor', 'New Type', '1.x');

        self::assertSame('New Vendor', $model->manufacturer);
        self::assertSame('1.x', $model->firmwareProfile);
    }

    public function testCapabilityVerificationIsExplicit(): void
    {
        self::assertNotSame(
            CapabilityVerification::Documented,
            CapabilityVerification::DeviceTested
        );
        self::assertSame('video_preview', DeviceCapability::VideoPreview->value);
    }

    public function testAssignmentToApartmentIsOptional(): void
    {
        $identity = new DeviceIdentity('device-01', '2N', 'IP Verso 2.0', 'aabbccddeeff');
        $device = new ManagedDevice($identity, 'model-01', null, 'Door A');

        self::assertNull($device->unitId);
        self::assertSame('aa:bb:cc:dd:ee:ff', $device->identity->macAddress);
    }

    public function testInvalidUnitIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $identity = new DeviceIdentity('device-01', 'Fanvil', 'i56A', 'aabbccddeeff');
        new ManagedDevice($identity, 'model-01', 0, 'WE08');
    }

    public function testBlankManufacturerIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeviceModel('model-01', ' ', 'Device');
    }
}
