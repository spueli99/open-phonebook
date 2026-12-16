<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\YealinkT54wDirectSipLabRenderer;
use OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan;
use PHPUnit\Framework\TestCase;

final class YealinkT54wDirectSipLabRendererTest extends TestCase
{
    public function testRendersOnlyVerifiedSyntaxCandidateForStoredSipUriOrder(): void
    {
        $plan = $this->plan([
            'sip:we08@10.30.8.20',
            'sip:we08@10.30.8.21:5060',
        ]);

        $artifact = (new YealinkT54wDirectSipLabRenderer())->render(
            $plan,
            'V96_86',
            'Wohnung 08'
        );

        self::assertSame(
            "#!version:1.0.0.1\n"
            . "account.1.label = Wohnung 08\n"
            . "account.1.display_name = Wohnung 08\n"
            . "linekey.1.type = 13\n"
            . "linekey.1.value = sip:we08@10.30.8.20\n"
            . "linekey.1.label = Ziel 1\n"
            . "linekey.2.type = 13\n"
            . "linekey.2.value = sip:we08@10.30.8.21:5060\n"
            . "linekey.2.label = Ziel 2\n",
            $artifact->content
        );
        self::assertSame($plan->fingerprint, $artifact->configurationRevision);
        self::assertStringNotContainsString('password', $artifact->content);
        self::assertStringNotContainsString('sip_server', $artifact->content);
    }

    public function testRejectsUnsupportedManufacturerOrPhone(): void
    {
        $plan = new ResolvedDeviceCallPlan(
            new DeviceIdentity('phone-1', 'Fanvil', 'i56A', '02:aa:bb:cc:dd:ee'),
            8,
            ['sip:a@10.30.8.20']
        );

        $this->expectException(InvalidArgumentException::class);
        (new YealinkT54wDirectSipLabRenderer())->render($plan, 'V96_86', 'WE08');
    }

    public function testRejectsNewlineInjectionInLabel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new YealinkT54wDirectSipLabRenderer())->render(
            $this->plan(['sip:a@10.30.8.20']),
            'V96_86',
            "WE08\naccount.1.password = bypass"
        );
    }

    public function testRejectsMissingFirmwareProfile(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new YealinkT54wDirectSipLabRenderer())->render(
            $this->plan(['sip:a@10.30.8.20']),
            '',
            'WE08'
        );
    }

    /**
     * @param list<string> $uris
     */
    private function plan(array $uris): ResolvedDeviceCallPlan
    {
        return new ResolvedDeviceCallPlan(
            new DeviceIdentity('phone-1', 'Yealink', 'SIP-T54W', '02:aa:bb:cc:dd:ee'),
            8,
            $uris
        );
    }
}
