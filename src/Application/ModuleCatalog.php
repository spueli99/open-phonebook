<?php

declare(strict_types=1);

namespace OpenPhonebook\Application;

use InvalidArgumentException;
use OpenPhonebook\Config\DeploymentProfile;

final class ModuleCatalog
{
    /**
     * @param array<string, bool> $enabled
     */
    private function __construct(private readonly array $enabled)
    {
    }

    public static function forProfile(DeploymentProfile $profile): self
    {
        $modules = match ($profile) {
            DeploymentProfile::SharedHosting => [
                ModuleId::Phonebook,
                ModuleId::Devices,
                ModuleId::Telephony,
                ModuleId::Notifications,
                ModuleId::Operations,
                ModuleId::GoogleContacts,
                ModuleId::WebPush,
            ],
            DeploymentProfile::Appliance => [
                ModuleId::Phonebook,
                ModuleId::Locations,
                ModuleId::Devices,
                ModuleId::Telephony,
                ModuleId::Provisioning,
                ModuleId::Notifications,
                ModuleId::Operations,
                ModuleId::MonitorIntegration,
            ],
        };

        $enabled = [];

        foreach (ModuleId::cases() as $module) {
            $enabled[$module->value] = false;
        }

        foreach ($modules as $module) {
            $enabled[$module->value] = true;
        }

        return new self($enabled);
    }

    public function isEnabled(ModuleId $module): bool
    {
        return $this->enabled[$module->value];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    public function withOverrides(array $overrides): self
    {
        $enabled = $this->enabled;

        foreach ($overrides as $moduleId => $value) {
            $module = ModuleId::tryFrom($moduleId);

            if ($module === null) {
                throw new InvalidArgumentException(
                    'Unsupported module override: ' . $moduleId
                );
            }

            if (!is_bool($value)) {
                throw new InvalidArgumentException(
                    'Module override must be boolean: ' . $moduleId
                );
            }

            $enabled[$module->value] = $value;
        }

        return new self($enabled);
    }

    /**
     * @return list<ModuleId>
     */
    public function enabledModules(): array
    {
        $modules = [];

        foreach (ModuleId::cases() as $module) {
            if ($this->isEnabled($module)) {
                $modules[] = $module;
            }
        }

        return $modules;
    }
}
