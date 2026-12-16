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
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
use OpenPhonebook\V2\Provisioning\BuildingDoorProfileRepository;
use OpenPhonebook\V2\Provisioning\VendorProvisioningFilenameResolver;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\V2\Devices\TrustedDeviceSingleEnrollmentService;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use OpenPhonebook\Web\Request;
use PDO;
use Throwable;

final readonly class SqliteLocalAdminActions
{
    public function __construct(
        private PDO $database,
        private ?string $applicationKey = null
    ) {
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

                $this->database->beginTransaction();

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

            case 'configure_house_door':
                $buildingId = Request::postPositiveInt('building_id');
                $building = $locationsRepo->findBuilding($buildingId);
                $site = $building === null ? null : $locationsRepo->findSite($building->siteId);

                if ($building === null || !$building->isActive || $site === null || !$site->isActive) {
                    throw new InvalidArgumentException('Unknown or inactive house.');
                }

                $doorRegistered = false;

                foreach ($catalog->allDevices() as $candidate) {
                    if (
                        $candidate->isActive
                        && $candidate->buildingId === $buildingId
                        && $candidate->unitId === null
                        && $candidate->identity->manufacturer === '2N'
                        && $candidate->identity->model === 'IP Verso 2.0'
                    ) {
                        $doorRegistered = true;
                        break;
                    }
                }

                if (!$doorRegistered) {
                    throw new InvalidArgumentException('Register the 2N door device at the house first.');
                }

                if ($this->applicationKey === null) {
                    throw new InvalidArgumentException('Encryption key is unavailable.');
                }

                $sipUri = Request::postString('door_sip_uri');
                $dtmfCode = Request::postString('dtmf_code');
                $this->database->beginTransaction();

                try {
                    (new BuildingDoorProfileRepository(
                        $this->database,
                        $this->applicationKey
                    ))->save($buildingId, $sipUri, $dtmfCode);
                    (new AuditEventRepository($this->database))->record(
                        AuditEventType::BuildingDoorProfileChanged,
                        $actorId,
                        AuditTargetType::Building,
                        $buildingId,
                        ['sip_sha256' => hash('sha256', $sipUri), 'door_code_updated' => true]
                    );
                    $this->database->commit();
                } catch (Throwable $exception) {
                    if ($this->database->inTransaction()) {
                        $this->database->rollBack();
                    }

                    throw $exception;
                }

                return 'Türstation-SIP und Türöffnercode für das Haus gespeichert.';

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

                $registeredModel = $catalog->findModel($registered->deviceModelId);

                if (
                    $registered->status === DeviceLifecycleStatus::Approved
                    && $registered->identity->manufacturer === 'Yealink'
                    && $registered->identity->model === 'SIP-T54W'
                    && $registeredModel?->firmwareProfile === '96.87.0.20'
                ) {
                    return $this->issueT54wCredentials(
                        $registered->identity->deviceId,
                        $repositories
                    );
                }

                return $registered->status === DeviceLifecycleStatus::Approved
                    ? 'Gerät erfasst und gemäß geprüfter WEG-Richtlinie freigegeben.'
                    : 'Gerät erfasst; automatische Freigabe und Provisionierung sind noch gesperrt.';

            case 'issue_device_credentials':
                return $this->issueT54wCredentials(
                    Request::postString('device_id'),
                    $repositories
                );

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

    private function issueT54wCredentials(
        string $deviceId,
        LocalV2RepositoryFactory $repositories
    ): string {
        $catalog = $repositories->catalog();
        $policies = $repositories->policies();
        $device = $catalog->findDevice($deviceId);
        $provisioning = $repositories->provisioning();

        if (
            $device === null
            || !$device->isActive
            || $device->status !== DeviceLifecycleStatus::Approved
            || !$policies->allowsAutoApproval($device->deviceModelId)
            || $provisioning->credentialHash($deviceId) !== null
        ) {
            throw new InvalidArgumentException('Device is not eligible for new credentials.');
        }

        $model = $catalog->findModel($device->deviceModelId);
        $filename = (new VendorProvisioningFilenameResolver())->forDevice($device->identity);

        if (
            $model === null || $model->firmwareProfile !== '96.87.0.20'
            || $filename === null
            || $model->manufacturer !== 'Yealink'
            || $model->model !== 'SIP-T54W'
        ) {
            throw new InvalidArgumentException('No supported device profile is available.');
        }

        // Initial profile contains only a safe label. House SIP and DTMF
        // settings are resolved separately at delivery, after authorization.
        if (preg_match('/^[a-zA-Z0-9 ._()-]{1,48}$/D', $device->displayName) !== 1) {
            throw new InvalidArgumentException('T54W display name is not CFG safe.');
        }

        if ($provisioning->currentProfile($deviceId) === null) {
            $provisioning->publishProfile(new ProvisioningProfile(
                $deviceId,
                'initial-' . substr(hash('sha256', $deviceId), 0, 12),
                ['display_name' => $device->displayName]
            ));
        }

        $issued = (new DeviceCredentialService($provisioning, $catalog))->issue($deviceId);

        return 'Neuer Gerätezugang für ' . $device->displayName
            . ' (MAC ' . $device->identity->macAddress . '): '
            . 'Benutzerkennung ' . $issued->username
            . ', CFG ' . $filename->fileName
            . ', Einmalpasswort ' . $issued->password
            . '. Gerätespezifische Zugangsdaten sicher speichern;'
            . ' nicht erneut abrufbar.';
    }
}
