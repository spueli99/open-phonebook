<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
use PHPUnit\Framework\TestCase;

final class ProvisioningProfileTest extends TestCase
{
    public function testAcceptsDeviceScopedNonSecretSettings(): void
    {
        $profile = new ProvisioningProfile(
            'device-01',
            'revision_2',
            ['display_name' => 'WE08', 'sip_port' => 5060, 'video_enabled' => true]
        );

        self::assertSame('WE08', $profile->settings['display_name']);
        self::assertSame('revision_2', $profile->revision);
    }

    public function testRejectsSecretsInPlaintextSettings(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProvisioningProfile('device-01', 'r1', ['sip_password' => 'sensitive']);
    }

    public function testRejectsInvalidRevision(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProvisioningProfile('device-01', '../other', ['display_name' => 'WE08']);
    }

    public function testRejectsNulBytes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProvisioningProfile('device-01', 'r1', ['display_name' => "WE08\0"]);
    }
}
