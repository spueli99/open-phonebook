<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use RuntimeException;

/**
 * Builds a T54W lab CFG from its actual building assignment.
 * The encrypted door code is decrypted only after the delivery gate
 * has already authenticated and approved the specific managed device.
 */
final readonly class YealinkT54wBuildingAdapter implements VendorProvisioningAdapterInterface
{
    public function __construct(
        private DeviceCatalogRepositoryInterface $catalog,
        private BuildingDoorProfileRepository $doors
    ) {
    }

    public function supports(DeviceIdentity $device): bool
    {
        return $device->manufacturer === 'Yealink' && $device->model === 'SIP-T54W';
    }

    public function render(
        DeviceIdentity $device,
        ProvisioningRequest $request,
        array $settings
    ): ProvisioningArtifact {
        $base = (new YealinkT54wProvisioningAdapter())->render($device, $request, $settings);
        $managed = $this->catalog->findDevice($device->deviceId);
        $model = $managed === null ? null : $this->catalog->findModel($managed->deviceModelId);

        if (
            $managed === null || $managed->buildingId === null
            || $managed->unitId === null || $model === null
            || $model->firmwareProfile !== '96.87.0.20'
            || $managed->identity->macAddress !== $device->macAddress
        ) {
            throw new RuntimeException('T54W building or firmware not eligible.');
        }

        $door = $this->doors->forBuilding($managed->buildingId);
        $capabilities = $this->catalog->capabilities($model->id);

        if (
            ($capabilities[DeviceCapability::DirectSip->value] ?? null)
                !== CapabilityVerification::DeviceTested
            || ($capabilities[DeviceCapability::DoorUnlock->value] ?? null)
                !== CapabilityVerification::DeviceTested
        ) {
            // Door functionality is never issued before an actual hardware test.
            return $base;
        }

        if ($door === null) {
            // Door settings are never guessed; provisioning only the label is safe.
            return $base;
        }

        $content = $base->content
            . "account.1.dtmf.type = 1\n" // Yealink: 1 = RTP/RFC 2833
            . "linekey.1.type = 13\n"
            . 'linekey.1.value = ' . $door['sip_uri'] . "\n"
            . "linekey.1.label = Haustür\n"
            . "linekey.2.type = 11\n"
            . 'linekey.2.value = ' . $door['dtmf_code'] . "\n"
            . "linekey.2.label = Tür öffnen\n";

        return new ProvisioningArtifact(
            $content,
            $base->contentType,
            hash('sha256', $base->configurationRevision . ':' . $content)
        );
    }
}
