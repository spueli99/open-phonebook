<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\TelephonyMode;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use PHPUnit\Framework\TestCase;

final class DirectSipTelephonyAdapterTest extends TestCase
{
    public function testResolvesValidatedPeerSipUris(): void
    {
        $adapter = new DirectSipTelephonyAdapter();
        $device = new DeviceIdentity('device-01', '2N', 'IP Verso 2.0', 'aabbccddeeff');

        self::assertSame(TelephonyMode::DirectSip, $adapter->mode());
        self::assertSame(
            ['sip:we08@10.30.8.20:5060', 'sip:we08@indoor.example.local'],
            $adapter->resolveDestinations(
                $device,
                ['sip:we08@10.30.8.20:5060', 'sip:we08@indoor.example.local']
            )
        );
    }

    public function testRejectsSipInjection(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DirectSipDestination("sip:we08@10.30.8.20\r\nX-Header: injected");
    }

    public function testRejectsEmbeddedCredentialsAndInvalidPort(): void
    {
        foreach (['sip:user:password@10.30.8.20', 'sip:we08@10.30.8.20:99999'] as $uri) {
            try {
                new DirectSipDestination($uri);
                self::fail('Unsafe destination was accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function testRejectsDuplicateAndEmptyUnitTargets(): void
    {
        $destination = new DirectSipDestination('sip:we08@10.30.8.20');

        $this->expectException(InvalidArgumentException::class);

        new UnitCallTargets(8, [$destination, $destination]);
    }

    public function testEmptyDestinationsFailClosed(): void
    {
        $adapter = new DirectSipTelephonyAdapter();
        $device = new DeviceIdentity('device-01', '2N', 'IP Verso 2.0', 'aabbccddeeff');

        $this->expectException(InvalidArgumentException::class);

        $adapter->resolveDestinations($device, []);
    }
}
