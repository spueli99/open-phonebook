<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use InvalidArgumentException;
use OpenPhonebook\Audit\AuditEventRepository;
use OpenPhonebook\Audit\AuditEventType;
use OpenPhonebook\Audit\AuditTargetType;
use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\VendorProvisioningFilenameResolver;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Devices\TrustedDeviceBatchEnrollmentService;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\V2\Devices\TrustedDeviceSingleEnrollmentService;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use OpenPhonebook\Web\Request;
use PDO;
use Throwable;

final readonly class SqliteLocalAdminActions
{
    public function __construct(private PDO $database)
    {
    }

    /**
     * Caller MUST enforce secure administrator session and CSRF first.
     */
    public function execute(string $action, int $actorId): string
    {
        $locationsRepo = new LocationRepository($this->database);
        $locations = new LocationManagementService($locationsRepo);
        $repositories = new LocalV2RepositoryFactory($this->database);
        $catalog = $repositories->catalog();
        $policies = $repositories->policies();

        switch ($action) {
            case 'create_site':
                $locations->createSite(Request::postString('name'));
                return 'Standort angelegt.';

            case 'create_building':
                $locations->createBuilding(
                    Request::postPositiveInt('site_id'),
                    Request::postString('name'),
                    Request::postString('code')
                );
                return 'Haus angelegt.';

            case 'create_unit':
                $locations->createUnit(
                    Request::postPositiveInt('building_id'),
                    Request::postString('name'),
                    Request::postString('code')
                );
                return 'Wohnung angelegt.';

            case 'create_model':
                $catalog->addModel(new DeviceModel(
                    UuidV4::generate(),
                    Request::postString('manufacturer'),
                    Request::postString('model'),
                    Request::postString('firmware')
                ));
                return 'Gerätemodell angelegt.';

            case 'verify_capability':
                $modelId = Request::postString('model_id');
                $capability = DeviceCapability::tryFrom(Request::postString('capability'));
                $evidence = Request::postString('evidence');
                $confirmation = Request::postString('confirmed');

                $testedModel = $catalog->findModel($modelId);

                if (
                    $testedModel === null || $testedModel->firmwareProfile === ''
                    || $capability === null
                    || $confirmation !== 'yes'
                    || strlen($evidence) < 12 || strlen($evidence) > 240
                    || preg_match('/[\\x00-\\x1F\\x7F]/', $evidence) === 1
                ) {
                    throw new InvalidArgumentException('Actual physical test and evidence are required.');
                }

                if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                    $this->database->exec('BEGIN IMMEDIATE');
                } else {
                    $this->database->beginTransaction();
                }

                try {
                    $catalog->setCapability($modelId, $capability, CapabilityVerification::DeviceTested);
                    (new AuditEventRepository($this->database))->record(
                        AuditEventType::DeviceCapabilityVerified,
                        $actorId,
                        AuditTargetType::System,
                        1,
                        [
                            'model_id' => $modelId,
                            'capability' => $capability->value,
                            'evidence_sha256' => hash('sha256', $evidence),
                        ]
                    );
                    $this->database->commit();
                } catch (Throwable $exception) {
                    if ($this->database->inTransaction()) {
                        $this->database->rollBack();
                    }

                    throw $exception;
                }

                return 'Hardwaretest für das Firmwareprofil vermerkt; Freigabe separat aktivieren.';

            case 'set_policy':
                $modelId = Request::postString('model_id');
                $mode = Request::postString('mode');
                $model = $catalog->findModel($modelId);

                if ($model === null || !in_array($mode, ['trusted', 'disabled'], true)) {
                    throw new InvalidArgumentException('Invalid model or mode.');
                }

                if ($mode === 'trusted') {
                    $caps = $catalog->capabilities($modelId);

                    if (
                        $model->firmwareProfile === ''
                        || (
                            ($caps[DeviceCapability::HttpProvisioning->value] ?? null)
                                !== CapabilityVerification::DeviceTested
                            && ($caps[DeviceCapability::HttpsProvisioning->value] ?? null)
                                !== CapabilityVerification::DeviceTested
                        )
                    ) {
                        throw new InvalidArgumentException('Model is not hardware tested.');
                    }
                }

                $policies->setAutoApproval($modelId, $mode === 'trusted', $actorId);
                return 'WEG-weite Modellrichtlinie aktualisiert.';

            case 'register_device':
                $buildingId = Request::postPositiveInt('building_id');
                $unitIdRaw = Request::postString('unit_id');
                $unitId = $unitIdRaw === '' ? null : Request::postPositiveInt('unit_id');
                $enrollment = new TrustedDeviceEnrollmentService(
                    new DeviceManagementService($catalog, $locationsRepo),
                    $catalog,
                    $locationsRepo,
                    $policies
                );
                $registered = (new TrustedDeviceSingleEnrollmentService(
                    $this->database,
                    $catalog,
                    $locationsRepo,
                    $enrollment
                ))->register(
                    $buildingId,
                    $unitId,
                    Request::postString('model_id'),
                    Request::postString('mac_address'),
                    Request::postString('display_name'),
                    $actorId
                );

                return $registered->status === DeviceLifecycleStatus::Approved
                    ? 'Gerät erfasst und gemäß geprüfter WEG-Richtlinie freigegeben.'
                    : 'Gerät erfasst; automatische Freigabe und Provisionierung sind noch gesperrt.';

            case 'batch':
                $enrollment = new TrustedDeviceEnrollmentService(
                    new DeviceManagementService($catalog, $locationsRepo),
                    $catalog,
                    $locationsRepo,
                    $policies
                );
                $result = (new TrustedDeviceBatchEnrollmentService(
                    $this->database,
                    $catalog,
                    $locationsRepo,
                    $enrollment
                ))->register(
                    Request::postPositiveInt('building_id'),
                    Request::postString('model_id'),
                    Request::postString('entries'),
                    $actorId
                );
                return sprintf(
                    '%d Geräte erfasst, davon %d nach zentraler Richtlinie freigegeben.',
                    $result->registered,
                    $result->approved
                );

            case 'issue_new_credentials':
                $provisioning = $repositories->provisioning();
                $credentialService = new DeviceCredentialService($provisioning, $catalog);
                $filenameResolver = new VendorProvisioningFilenameResolver();
                $candidates = [];

                foreach ($catalog->allDevices() as $device) {
                    if (
                        !$device->isActive
                        || $device->status !== DeviceLifecycleStatus::Approved
                        || !$policies->allowsAutoApproval($device->deviceModelId)
                        || $provisioning->credentialHash($device->identity->deviceId) !== null
                    ) {
                        continue;
                    }

                    $model = $catalog->findModel($device->deviceModelId);

                    if ($model === null || $model->firmwareProfile === '') {
                        continue;
                    }

                    $file = $filenameResolver->forDevice($device->identity);

                    if ($file === null) {
                        continue;
                    }

                    $candidates[] = [$device, $file->fileName];
                }

                if (count($candidates) > 100) {
                    throw new InvalidArgumentException('At most 100 devices may be initialized at once.');
                }

                if ($candidates === []) {
                    return 'Keine neuen Gerätezugänge erforderlich.';
                }

                if ($this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                    $this->database->exec('BEGIN IMMEDIATE');
                } else {
                    $this->database->beginTransaction();
                }

                try {
                    $lines = ['MAC;GERAETE_ID;DATEINAME;EINMALPASSWORT'];

                    foreach ($candidates as [$device, $filename]) {
                        if (
                            $provisioning->credentialHash($device->identity->deviceId) !== null
                            || !$policies->allowsAutoApproval($device->deviceModelId)
                        ) {
                            continue;
                        }

                        $issued = $credentialService->issue($device->identity->deviceId);
                        $lines[] = $device->identity->macAddress . ';' . $issued->username
                            . ';' . $filename . ';' . $issued->password;
                    }

                    $this->database->commit();
                    return implode("\n", $lines);
                } catch (Throwable $exception) {
                    if ($this->database->inTransaction()) {
                        $this->database->rollBack();
                    }

                    throw $exception;
                }

            case 'call_targets':
                $unitId = Request::postPositiveInt('unit_id');
                $raw = Request::postString('targets');
                $lines = preg_split('/\r\n|\n|\r/', $raw);

                if ($unitId < 1 || $lines === false || $lines === [] || count($lines) > 4) {
                    throw new InvalidArgumentException('Invalid target count.');
                }

                $destinations = [];

                foreach ($lines as $line) {
                    $destinations[] = new DirectSipDestination(trim($line));
                }

                $repositories->callTargets()->save(
                    new UnitCallTargets($unitId, $destinations),
                    $actorId
                );
                return 'Wohnungsrufziele gespeichert.';
        }

        throw new InvalidArgumentException('Unknown admin action.');
    }
}
