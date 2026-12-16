<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

use OpenPhonebook\Application\UuidV4;

/**
 * Known catalog entries are disabled and unverified by default.
 * A new firmware profile is registered separately after hardware inspection.
 */
final class SupportedDeviceModels
{
    /** @return list<array{manufacturer: string, model: string}> */
    public static function supported(): array
    {
        return [
            ['manufacturer' => '2N', 'model' => 'IP Verso 2.0'],
            ['manufacturer' => 'Fanvil', 'model' => 'i56A'],
            ['manufacturer' => 'Fanvil', 'model' => 'i506W'],
            ['manufacturer' => 'Fanvil', 'model' => 'i501'],
            ['manufacturer' => 'Yealink', 'model' => 'SIP-T54W'],
        ];
    }

    public static function seed(DeviceCatalogRepositoryInterface $catalog): void
    {
        $existing = [];

        foreach ($catalog->allModels() as $model) {
            $existing[$model->manufacturer . '/' . $model->model] = true;
        }

        foreach (self::supported() as $definition) {
            $key = $definition['manufacturer'] . '/' . $definition['model'];

            if (isset($existing[$key])) {
                continue;
            }

            $catalog->addModel(new DeviceModel(
                UuidV4::generate(),
                $definition['manufacturer'],
                $definition['model']
            ));
        }
    }

    private function __construct()
    {
    }
}
