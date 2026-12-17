<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Admin;

use InvalidArgumentException;
use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\Locations\LocationRepository;
use OpenPhonebook\V2\Devices\CapabilityVerification;
use OpenPhonebook\V2\Devices\DeviceCapability;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Storage\LocalV2RepositoryFactory;
use OpenPhonebook\V2\Devices\TrustedDeviceEnrollmentService;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use OpenPhonebook\Web\Request;
use PDO;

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
                $unitId = Request::postPositiveInt('unit_id');
                $model = $catalog->findModel(Request::postString('model_id'));
                if ($buildingId < 1 || $model === null) {
                    throw new InvalidArgumentException('Choose a building and known device model.');
                }

                $device = new ManagedDevice(
                    new DeviceIdentity(
                        UuidV4::generate(),
                        $model->manufacturer,
                        $model->model,
                        Request::postString('mac_address')
                    ),
                    $model->id,
                    $unitId > 0 ? $unitId : null,
                    Request::postString('display_name'),
                    true,
                    $buildingId
                );

                $enrollment = new TrustedDeviceEnrollmentService(
                    new DeviceManagementService($catalog, $locationsRepo),
                    $catalog,
                    $locationsRepo,
                    $policies
                );
                $saved = $enrollment->register($device);
                return $saved->status->value === 'approved'
                    ? 'Gerät angelegt und nach zentraler Modellrichtlinie freigegeben.'
                    : 'Gerät angelegt. Provisioning bleibt bis zur Modellfreigabe gesperrt.';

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
