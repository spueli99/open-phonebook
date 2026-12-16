<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;

/**
 * Produces a conservative, read-only internal readiness assessment.
 *
 * No vendor is implicitly approved: production construction uses zero
 * vendor declarations until firmware-matched physical testing is complete.
 */
final readonly class CallPlanReadinessService
{
    /**
     * @param list<VendorCallPlanReadinessInterface> $vendors
     */
    public function __construct(
        private DeviceCallPlanResolver $plans,
        private DeviceCatalogRepositoryInterface $catalog,
        private array $vendors = []
    ) {
    }

    public function inspect(string $deviceId): CallPlanReadinessReport
    {
        $plan = $this->plans->resolve($deviceId);

        if ($plan === null) {
            return new CallPlanReadinessReport(CallPlanReadinessStatus::NoEligiblePlan);
        }

        $device = $this->catalog->findDevice($deviceId);

        if (
            $device === null
            || $device->identity->deviceId !== $plan->device->deviceId
            || $device->identity->macAddress !== $plan->device->macAddress
            || $device->identity->manufacturer !== $plan->device->manufacturer
            || $device->identity->model !== $plan->device->model
        ) {
            return new CallPlanReadinessReport(CallPlanReadinessStatus::NoEligiblePlan);
        }

        $model = $this->catalog->findModel($device->deviceModelId);

        if (
            $model === null
            || $model->manufacturer !== $device->identity->manufacturer
            || $model->model !== $device->identity->model
            || $model->firmwareProfile === ''
        ) {
            return $this->report(CallPlanReadinessStatus::ModelUnverified, $plan);
        }

        $capabilities = $this->catalog->capabilities($model->id);

        if (
            ($capabilities[DeviceCapability::DirectSip->value] ?? null)
                !== CapabilityVerification::DeviceTested
            || (
                count($plan->destinationUris) > 1
                && ($capabilities[DeviceCapability::MultipleCallTargets->value] ?? null)
                    !== CapabilityVerification::DeviceTested
            )
        ) {
            return $this->report(CallPlanReadinessStatus::CapabilityUnverified, $plan);
        }

        foreach ($this->vendors as $vendor) {
            if ($vendor->supports($plan, $model->firmwareProfile)) {
                return $this->report(CallPlanReadinessStatus::ReadyForOfflineReview, $plan);
            }
        }

        return $this->report(CallPlanReadinessStatus::VendorRendererUnavailable, $plan);
    }

    private function report(
        CallPlanReadinessStatus $status,
        \OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan $plan
    ): CallPlanReadinessReport {
        return new CallPlanReadinessReport(
            $status,
            count($plan->destinationUris),
            $plan->fingerprint
        );
    }
}
