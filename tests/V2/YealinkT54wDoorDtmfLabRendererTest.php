<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\YealinkT54wDoorDtmfLabRenderer;
use PHPUnit\Framework\TestCase;

final class YealinkT54wDoorDtmfLabRendererTest extends TestCase
{
    public function testRendersDedicatedDoorCallAndManualInCallDtmfKey(): void
    {
        $device = new DeviceIdentity(
            'we20-t54w',
            'Yealink',
            'SIP-T54W',
            '02:aa:bb:cc:dd:20'
        );

        $artifact = (new YealinkT54wDoorDtmfLabRenderer())->render(
            $device,
            '96.87.0.20',
            'WE20 T54W',
            'sip:door@10.30.30.13',
            '9876'
        );

        self::assertSame(
            "#!version:1.0.0.1\n"
            . "account.1.label = WE20 T54W\n"
            . "account.1.display_name = WE20 T54W\n"
            . "account.1.dtmf.type = 1\n"
            . "linekey.1.type = 13\n"
            . "linekey.1.value = sip:door@10.30.30.13\n"
            . "linekey.1.label = Haustuer\n"
            . "linekey.2.type = 11\n"
            . "linekey.2.value = 9876\n"
            . "linekey.2.label = Tuer oeffnen\n",
            $artifact->content
        );
        self::assertSame('text/plain; charset=utf-8', $artifact->contentType);
        self::assertSame(32, strlen($artifact->configurationRevision));
        self::assertStringNotContainsString('password', $artifact->content);
        self::assertStringNotContainsString('account.1.sip_server', $artifact->content);
    }

    public function testRejectsWrongFirmware(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->renderer()->render($this->device(), '96.86.0.20', 'WE20', 'sip:door@10.30.30.13', '9876');
    }

    public function testRejectsAnotherPhoneModel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $other = new DeviceIdentity('device', 'Yealink', 'SIP-T58W', '02:aa:bb:cc:dd:20');
        $this->renderer()->render($other, '96.87.0.20', 'WE20', 'sip:door@10.30.30.13', '9876');
    }

    public function testRejectsCfgInjectionInName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->renderer()->render(
            $this->device(),
            '96.87.0.20',
            "WE20\naccount.1.password = hacked",
            'sip:door@10.30.30.13',
            '9876'
        );
    }

    public function testRejectsCfgInjectionInDoorCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->renderer()->render(
            $this->device(),
            '96.87.0.20',
            'WE20',
            'sip:door@10.30.30.13',
            "9876\naccount.1.password = hacked"
        );
    }

    public function testRejectsShortDoorCode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->renderer()->render($this->device(), '96.87.0.20', 'WE20', 'sip:door@10.30.30.13', '123');
    }

    public function testRejectsUnexpectedSipUri(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->renderer()->render(
            $this->device(),
            '96.87.0.20',
            'WE20',
            'sip:door@10.30.30.13;transport=tcp',
            '9876'
        );
    }

    public function testDoesNotExposePinThroughPredictableRevision(): void
    {
        $first = $this->renderer()->render(
            $this->device(),
            '96.87.0.20',
            'WE20',
            'sip:door@10.30.30.13',
            '9876'
        );
        $second = $this->renderer()->render(
            $this->device(),
            '96.87.0.20',
            'WE20',
            'sip:door@10.30.30.13',
            '9876'
        );

        self::assertNotSame($first->configurationRevision, $second->configurationRevision);
    }

    private function renderer(): YealinkT54wDoorDtmfLabRenderer
    {
        return new YealinkT54wDoorDtmfLabRenderer();
    }

    private function device(): DeviceIdentity
    {
        return new DeviceIdentity('we20-t54w', 'Yealink', 'SIP-T54W', '02:aa:bb:cc:dd:20');
    }
}
