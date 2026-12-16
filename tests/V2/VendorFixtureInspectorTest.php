<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\VendorFixtureInspector;
use PHPUnit\Framework\TestCase;

final class VendorFixtureInspectorTest extends TestCase
{
    public function testInspectsWellFormedSynthetic2nXmlWithoutApprovingIt(): void
    {
        $device = new DeviceIdentity('door-01', '2N', 'IP Verso 2.0', '00:87:12:aa:00:11');
        $fixture = '<?xml version="1.0"?><synthetic-fixture><name>Test</name></synthetic-fixture>';
        $result = (new VendorFixtureInspector())->inspect($device, 'firmware-unknown', $fixture);

        self::assertSame(hash('sha256', $fixture), $result->sha256);
        self::assertSame('IP Verso 2.0', $result->model);
        self::assertSame(strlen($fixture), $result->byteCount);
    }

    public function testRejectsXmlEntityDeclarations(): void
    {
        $device = new DeviceIdentity('door-01', '2N', 'IP Verso 2.0', '00:87:12:aa:00:11');
        $this->expectException(InvalidArgumentException::class);

        (new VendorFixtureInspector())->inspect(
            $device,
            '1.0',
            '<!DOCTYPE x [<!ENTITY file SYSTEM "file:///etc/passwd">]><x>&file;</x>'
        );
    }

    public function testRejectsLikelyCredentialMaterial(): void
    {
        $device = new DeviceIdentity('fanvil-01', 'Fanvil', 'i56A', '00:11:22:33:44:55');
        $this->expectException(InvalidArgumentException::class);
        (new VendorFixtureInspector())->inspect($device, '1.0', "CONFIG\naccount.password = 1234\n");
    }

    public function testRejectsUnsupportedModels(): void
    {
        $device = new DeviceIdentity('fanvil-01', 'Fanvil', 'i999', '00:11:22:33:44:55');
        $this->expectException(InvalidArgumentException::class);
        (new VendorFixtureInspector())->inspect($device, '1.0', "CONFIG\nFIELD=1\n");
    }

    public function testInspectsFanvilSyntheticTextFixtureWithoutAssumingSchema(): void
    {
        $device = new DeviceIdentity('fanvil-01', 'Fanvil', 'i506W', '00:11:22:33:44:55');
        $fixture = "SYNTHETIC TEST ONLY\nDISPLAY=UNIT\n";
        $result = (new VendorFixtureInspector())->inspect($device, 'unverified', $fixture);
        self::assertSame('i506W', $result->model);
    }
}
