<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\VendorProvisioningFilenameResolver;
use PHPUnit\Framework\TestCase;

final class VendorProvisioningFilenameResolverTest extends TestCase
{
    public function test2nVersoTwoUsesDocumentedModelPrefixAndDashedMac(): void
    {
        $device = new DeviceIdentity(
            'device-01',
            '2N',
            'IP Verso 2.0',
            '00:87:12:AA:00:11'
        );
        $resolver = new VendorProvisioningFilenameResolver();

        self::assertSame(
            'verso2-00-87-12-aa-00-11.xml',
            $resolver->forDevice($device)?->fileName
        );
        self::assertTrue($resolver->matches($device, 'verso2-00-87-12-aa-00-11.xml'));
        self::assertFalse($resolver->matches($device, 'hipve-00-87-12-aa-00-11.xml'));
    }

    public function testFanvilDevicesUseMacCfg(): void
    {
        $resolver = new VendorProvisioningFilenameResolver();

        foreach (['i56A', 'i506W', 'i501'] as $model) {
            $device = new DeviceIdentity('device-02', 'Fanvil', $model, '00:15:65:11:3A:F8');
            self::assertSame('001565113af8.cfg', $resolver->forDevice($device)?->fileName);
        }
    }

    public function testYealinkT54wUsesLowercaseMacCfg(): void
    {
        $device = new DeviceIdentity('device-03', 'Yealink', 'SIP-T54W', '00:15:65:74:B1:50');
        $resolver = new VendorProvisioningFilenameResolver();

        self::assertSame('00156574b150.cfg', $resolver->forDevice($device)?->fileName);
        self::assertFalse($resolver->matches($device, '00156574b151.cfg'));
        self::assertFalse($resolver->matches($device, '../00156574b150.cfg'));
    }

    public function testUnverifiedModelHasNoFilename(): void
    {
        $device = new DeviceIdentity('device-04', 'Fanvil', 'Unverified', '00:15:65:11:3a:f8');
        self::assertNull((new VendorProvisioningFilenameResolver())->forDevice($device));
    }
}
