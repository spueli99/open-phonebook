<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Application;

use InvalidArgumentException;
use OpenPhonebook\Application\ModuleCatalog;
use OpenPhonebook\Application\ModuleId;
use OpenPhonebook\Config\DeploymentProfile;
use PHPUnit\Framework\TestCase;

final class ModuleCatalogTest extends TestCase
{
    public function testSharedHostingKeepsExistingOptionalCloudModules(): void
    {
        $catalog = ModuleCatalog::forProfile(
            DeploymentProfile::SharedHosting
        );

        self::assertTrue($catalog->isEnabled(ModuleId::Phonebook));
        self::assertTrue($catalog->isEnabled(ModuleId::Devices));
        self::assertTrue($catalog->isEnabled(ModuleId::Telephony));
        self::assertTrue($catalog->isEnabled(ModuleId::Notifications));
        self::assertTrue($catalog->isEnabled(ModuleId::Operations));
        self::assertTrue($catalog->isEnabled(ModuleId::GoogleContacts));
        self::assertTrue($catalog->isEnabled(ModuleId::WebPush));

        self::assertFalse($catalog->isEnabled(ModuleId::Locations));
        self::assertFalse($catalog->isEnabled(ModuleId::Provisioning));
        self::assertFalse(
            $catalog->isEnabled(ModuleId::MonitorIntegration)
        );
    }

    public function testApplianceEnablesLocalFirstModules(): void
    {
        $catalog = ModuleCatalog::forProfile(
            DeploymentProfile::Appliance
        );

        self::assertTrue($catalog->isEnabled(ModuleId::Phonebook));
        self::assertTrue($catalog->isEnabled(ModuleId::Locations));
        self::assertTrue($catalog->isEnabled(ModuleId::Devices));
        self::assertTrue($catalog->isEnabled(ModuleId::Telephony));
        self::assertTrue($catalog->isEnabled(ModuleId::Provisioning));
        self::assertTrue($catalog->isEnabled(ModuleId::Notifications));
        self::assertTrue($catalog->isEnabled(ModuleId::Operations));
        self::assertTrue(
            $catalog->isEnabled(ModuleId::MonitorIntegration)
        );

        self::assertFalse($catalog->isEnabled(ModuleId::GoogleContacts));
        self::assertFalse($catalog->isEnabled(ModuleId::WebPush));
    }

    public function testOverridesReturnANewCatalog(): void
    {
        $base = ModuleCatalog::forProfile(
            DeploymentProfile::Appliance
        );
        $overridden = $base->withOverrides([
            ModuleId::GoogleContacts->value => true,
            ModuleId::Notifications->value => false,
        ]);

        self::assertFalse(
            $base->isEnabled(ModuleId::GoogleContacts)
        );
        self::assertTrue(
            $base->isEnabled(ModuleId::Notifications)
        );
        self::assertTrue(
            $overridden->isEnabled(ModuleId::GoogleContacts)
        );
        self::assertFalse(
            $overridden->isEnabled(ModuleId::Notifications)
        );
    }

    public function testNonBooleanModuleOverrideIsRejected(): void
    {
        $catalog = ModuleCatalog::forProfile(
            DeploymentProfile::Appliance
        );

        $this->expectException(InvalidArgumentException::class);

        $catalog->withOverrides([
            ModuleId::GoogleContacts->value => 'yes',
        ]);
    }

    public function testUnknownModuleOverrideIsRejected(): void
    {
        $catalog = ModuleCatalog::forProfile(
            DeploymentProfile::Appliance
        );

        $this->expectException(InvalidArgumentException::class);

        $catalog->withOverrides(['unknown' => true]);
    }
}
