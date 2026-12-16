<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use PHPUnit\Framework\TestCase;

final class DeviceIdentityTest extends TestCase
{
    public function testMacNormalization(): void
    {
        $device = new DeviceIdentity('device-01', 'Fanvil', 'i56A', 'AA-BB-CC-DD-EE-FF');

        self::assertSame('aa:bb:cc:dd:ee:ff', $device->macAddress);
    }

    public function testInvalidMacIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeviceIdentity('device-01', '2N', 'Verso 2.0', 'not-a-mac');
    }

    public function testEmptyModelIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DeviceIdentity('device-01', 'Yealink', '', 'aabbccddeeff');
    }
}
