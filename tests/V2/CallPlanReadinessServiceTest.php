<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\Locations\Building;
use OpenPhonebook\Locations\LocationRepositoryInterface;
use OpenPhonebook\Locations\Site;
use OpenPhonebook\Locations\Unit;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessService;
use OpenPhonebook\V2\Provisioning\CallPlanReadinessStatus;
use OpenPhonebook\V2\Provisioning\VendorCallPlanReadinessInterface;
use OpenPhonebook\V2\Telephony\DeviceCallPlanResolver;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\DirectSipTelephonyAdapter;
use OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan;
use OpenPhonebook\V2\Telephony\UnitCallTargetRepositoryInterface;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use PHPUnit\Framework\TestCase;

final class CallPlanReadinessServiceTest extends TestCase
{
    public function testNoVendorIsReadyByDefaultEvenWithTestedCapability(): void
    {
        $service = $this->service(
            1,
            'firmware-1',
            [DeviceCapability::DirectSip->value => CapabilityVerification::DeviceTested]
        );

        $report = $service->inspect('phone-01');

        self::assertSame(CallPlanReadinessStatus::VendorRendererUnavailable, $report->status);
        self::assertSame(1, $report->destinationCount);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', (string) $report->fingerprint);
    }

    public function testRejectsUnverifiedFirmwareOrDocumentedOnlyCapability(): void
    {
        $noFirmware = $this->service(
            1,
            '',
            [DeviceCapability::DirectSip->value => CapabilityVerification::DeviceTested]
        );
        self::assertSame(CallPlanReadinessStatus::ModelUnverified, $noFirmware->inspect('phone-01')->status);

        $documented = $this->service(
            1,
            'firmware-1',
            [DeviceCapability::DirectSip->value => CapabilityVerification::Documented]
        );
        self::assertSame(
            CallPlanReadinessStatus::CapabilityUnverified,
            $documented->inspect('phone-01')->status
        );
    }

    public function testMultipleDestinationsRequireSeparatelyTestedCapability(): void
    {
        $service = $this->service(
            2,
            'firmware-1',
            [DeviceCapability::DirectSip->value => CapabilityVerification::DeviceTested]
        );
        self::assertSame(
            CallPlanReadinessStatus::CapabilityUnverified,
            $service->inspect('phone-01')->status
        );
    }

    public function testOnlyExplicitVendorEvidencePermitsOfflineReview(): void
    {
        $vendor = new class implements VendorCallPlanReadinessInterface {
            public function supports(ResolvedDeviceCallPlan $plan, string $firmwareProfile): bool
            {
                return $firmwareProfile === 'firmware-1'
                    && $plan->device->model === 'i56A'
                    && count($plan->destinationUris) === 2;
            }
        };
        $service = $this->service(2, 'firmware-1', [
            DeviceCapability::DirectSip->value => CapabilityVerification::DeviceTested,
            DeviceCapability::MultipleCallTargets->value => CapabilityVerification::DeviceTested,
        ], [$vendor]);

        self::assertSame(
            CallPlanReadinessStatus::ReadyForOfflineReview,
            $service->inspect('phone-01')->status
        );
    }

    public function testSuspendedDeviceNeverReachesCapabilityReview(): void
    {
        $service = $this->service(1, 'firmware-1', [], [], DeviceLifecycleStatus::Suspended);
        $report = $service->inspect('phone-01');
        self::assertSame(CallPlanReadinessStatus::NoEligiblePlan, $report->status);
        self::assertNull($report->fingerprint);
        self::assertSame(0, $report->destinationCount);
    }

    /**
     * @param array<string, CapabilityVerification> $capabilities
     * @param list<VendorCallPlanReadinessInterface> $vendors
     */
    private function service(
        int $targetCount,
        string $firmware,
        array $capabilities,
        array $vendors = [],
        DeviceLifecycleStatus $status = DeviceLifecycleStatus::Approved
    ): CallPlanReadinessService {
        $devices = $this->createMock(DeviceCatalogRepositoryInterface::class);
        $locations = $this->createMock(LocationRepositoryInterface::class);
        $targets = $this->createMock(UnitCallTargetRepositoryInterface::class);
        $identity = new DeviceIdentity('phone-01', 'Fanvil', 'i56A', 'aa:bb:cc:dd:ee:ff');
        $device = new ManagedDevice($identity, 'model-1', 8, 'Indoor', true, 5, $status);
        $devices->method('findDevice')->willReturn($device);
        $devices->method('findModel')->willReturn(new DeviceModel('model-1', 'Fanvil', 'i56A', $firmware));
        $devices->method('capabilities')->willReturn($capabilities);
        $locations->method('findUnit')->willReturn(new Unit(8, 5, 'u8', 'Unit', 'WE08', true));
        $locations->method('findBuilding')->willReturn(new Building(5, 1, 'b5', 'House', '5', true));
        $locations->method('findSite')->willReturn(new Site(1, 's1', 'Estate', true));
        $destinations = [];

        for ($i = 0; $i < $targetCount; $i++) {
            $destinations[] = new DirectSipDestination('sip:we08@10.30.8.' . (20 + $i));
        }

        $targets->method('findForUnit')->willReturn(new UnitCallTargets(8, $destinations));
        $plans = new DeviceCallPlanResolver($devices, $locations, $targets, new DirectSipTelephonyAdapter());

        return new CallPlanReadinessService($plans, $devices, $vendors);
    }
}
