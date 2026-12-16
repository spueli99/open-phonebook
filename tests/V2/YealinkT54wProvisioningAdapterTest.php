<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Provisioning\ProvisioningRequest;
use OpenPhonebook\V2\Provisioning\YealinkT54wProvisioningAdapter;
use PHPUnit\Framework\TestCase;

final class YealinkT54wProvisioningAdapterTest extends TestCase
{
    public function testRendersDocumentedMacCfgHeaderAndDisplayFields(): void
    {
        $device = new DeviceIdentity('device-01', 'Yealink', 'SIP-T54W', '00156574b150');
        $request = new ProvisioningRequest('device-01', 'rev-01', 'https://phonebook.local/v2/provision/');

        $artifact = (new YealinkT54wProvisioningAdapter())->render(
            $device,
            $request,
            ['display_name' => 'WE08']
        );

        self::assertSame(
            "#!version:1.0.0.1\naccount.1.label = WE08\naccount.1.display_name = WE08\n",
            $artifact->content
        );
        self::assertSame('rev-01', $artifact->configurationRevision);
        self::assertStringNotContainsString('password', $artifact->content);
    }

    public function testRejectsInjectedCfgLines(): void
    {
        $device = new DeviceIdentity('device-01', 'Yealink', 'SIP-T54W', '00156574b150');
        $request = new ProvisioningRequest('device-01', 'rev-01', 'http://phonebook.local/v2/provision/');

        $this->expectException(InvalidArgumentException::class);

        (new YealinkT54wProvisioningAdapter())->render(
            $device,
            $request,
            ['display_name' => "WE08\naccount.1.password = stolen"]
        );
    }

    public function testRejectsCrossDeviceRequest(): void
    {
        $device = new DeviceIdentity('device-01', 'Yealink', 'SIP-T54W', '00156574b150');
        $request = new ProvisioningRequest('device-02', 'rev-01', 'https://phonebook.local/v2/provision/');
        $this->expectException(InvalidArgumentException::class);
        (new YealinkT54wProvisioningAdapter())->render($device, $request, ['display_name' => 'WE08']);
    }

    public function testRejectsUnreviewedSettings(): void
    {
        $device = new DeviceIdentity('device-01', 'Yealink', 'SIP-T54W', '00156574b150');
        $request = new ProvisioningRequest('device-01', 'rev-01', 'https://phonebook.local/v2/provision/');
        $this->expectException(InvalidArgumentException::class);
        (new YealinkT54wProvisioningAdapter())->render(
            $device,
            $request,
            ['display_name' => 'WE08', 'sip_uri' => 'sip:we08@10.30.8.20']
        );
    }

    public function testDoesNotSupportPreviousT42uModel(): void
    {
        $previous = new DeviceIdentity('device-02', 'Yealink', 'SIP-T42U', '00156574b152');
        self::assertFalse((new YealinkT54wProvisioningAdapter())->supports($previous));
    }

    public function testDoesNotSupportUnverifiedYealinkModels(): void
    {
        $device = new DeviceIdentity('device-02', 'Yealink', 'SIP-T46U', '00156574b151');
        self::assertFalse((new YealinkT54wProvisioningAdapter())->supports($device));
    }
}
