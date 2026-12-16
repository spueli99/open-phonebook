<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\PilotProbeAdapter;
use OpenPhonebook\V2\Provisioning\ProvisioningRequest;
use PHPUnit\Framework\TestCase;

final class PilotProbeAdapterTest extends TestCase
{
    public function testOnlySyntheticProbeIsSupported(): void
    {
        $adapter = new PilotProbeAdapter();

        self::assertTrue($adapter->supports(new DeviceIdentity(
            'probe',
            'Open Phonebook Test',
            'Provisioning Probe',
            'aabbccddeeff'
        )));
        self::assertFalse($adapter->supports(new DeviceIdentity(
            'fanvil',
            'Fanvil',
            'i56A',
            'aabbccddeefe'
        )));
        self::assertFalse($adapter->supports(new DeviceIdentity(
            '2n',
            '2N',
            'IP Verso 2.0',
            'aabbccddeeaa'
        )));
        self::assertFalse($adapter->supports(new DeviceIdentity(
            'yealink',
            'Yealink',
            'SIP-T42U',
            'aabbccddeeab'
        )));
    }

    public function testProbeIsNonSecretAndCarriesCurrentRevision(): void
    {
        $identity = new DeviceIdentity(
            'probe',
            'Open Phonebook Test',
            'Provisioning Probe',
            'aabbccddeeff'
        );
        $result = (new PilotProbeAdapter())->render(
            $identity,
            new ProvisioningRequest('probe', 'revision-03', 'http://localhost/v2/provision/'),
            ['display_name' => 'Pilot']
        );

        self::assertSame("open-phonebook-v2-probe=revision-03\n", $result->content);
        self::assertSame('text/plain; charset=utf-8', $result->contentType);
    }
}
