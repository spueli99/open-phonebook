<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Config;

use InvalidArgumentException;
use OpenPhonebook\Config\DeploymentProfile;
use PHPUnit\Framework\TestCase;

final class DeploymentProfileTest extends TestCase
{
    public function testSupportedProfilesAreParsed(): void
    {
        self::assertSame(
            DeploymentProfile::SharedHosting,
            DeploymentProfile::fromValue('shared_hosting')
        );
        self::assertSame(
            DeploymentProfile::Appliance,
            DeploymentProfile::fromValue('appliance')
        );
    }

    public function testUnsupportedProfileIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeploymentProfile::fromValue('unsupported');
    }

    public function testNonStringProfileIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeploymentProfile::fromValue(true);
    }
}
