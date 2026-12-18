<?php

declare(strict_types=1);

use OpenPhonebook\Application\UuidV4;
use OpenPhonebook\Database\ConnectionFactory;
use OpenPhonebook\Locations\LocationManagementService;
use OpenPhonebook\V2\Persistence\ImLocationRepository as LocationRepository;
use OpenPhonebook\V2\Devices\DeviceIdentity;
use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use OpenPhonebook\V2\Devices\DeviceManagementService;
use OpenPhonebook\V2\Devices\DeviceModel;
use OpenPhonebook\V2\Devices\ManagedDevice;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Provisioning\DeviceCredentialService;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Provisioning\ProvisioningProfile;
use OpenPhonebook\V2\Provisioning\PilotProbeAdapter;
use OpenPhonebook\V2\Provisioning\ProvisioningDeliveryService;
use OpenPhonebook\V2\Provisioning\ProvisioningTransportPolicy;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$database = ConnectionFactory::create([
    'host' => getenv('OPENPHONEBOOK_DB_HOST') ?: '',
    'port' => (int) (getenv('OPENPHONEBOOK_DB_PORT') ?: 3306),
    'name' => getenv('OPENPHONEBOOK_DB_NAME') ?: '',
    'user' => getenv('OPENPHONEBOOK_DB_USER') ?: '',
    'password' => getenv('OPENPHONEBOOK_DB_PASSWORD') ?: '',
]);

$locations = new LocationManagementService(new LocationRepository($database));
$site = $locations->createSite('Provisioning integration');
$building = $locations->createBuilding($site->id, 'Test', 'T');
$unit = $locations->createUnit($building->id, 'WE Test', 'WE-T');

$catalog = new MariaDbDeviceCatalogRepository($database);
$management = new DeviceManagementService($catalog, new LocationRepository($database));
$provisioning = new MariaDbProvisioningRepository($database);
$credentials = new DeviceCredentialService($provisioning, $catalog);
$modelId = UuidV4::generate();
$deviceId = UuidV4::generate();
$mac = sprintf('02:dd:ee:%02x:%02x:%02x', random_int(0, 255), random_int(0, 255), random_int(0, 255));

$catalog->addModel(new DeviceModel($modelId, 'Open Phonebook Test', 'Provisioning Probe'));
$management->register(
    new ManagedDevice(
        new DeviceIdentity($deviceId, 'Open Phonebook Test', 'Provisioning Probe', $mac),
        $modelId,
        $unit->id,
        'Test station',
        true,
        $building->id
    )
);
$management->transition($deviceId, DeviceLifecycleStatus::Approved);

$issued = $credentials->issue($deviceId);
if ($issued->username !== $deviceId || !$credentials->authenticate($deviceId, $issued->password)) {
    throw new RuntimeException('Device credential issue/auth failed.');
}

$storedHash = $provisioning->credentialHash($deviceId);
if (!is_string($storedHash) || $storedHash === $issued->password) {
    throw new RuntimeException('Credential must be stored as a hash only.');
}

$provisioning->publishProfile(new ProvisioningProfile(
    $deviceId,
    'revision-01',
    ['display_name' => 'First', 'sip_port' => 5060]
));
$provisioning->publishProfile(new ProvisioningProfile(
    $deviceId,
    'revision-02',
    ['display_name' => 'Second', 'sip_port' => 5060]
));
$active = $provisioning->currentProfile($deviceId);
if (
    $active === null || $active->revision !== 'revision-02'
    || $active->settings['display_name'] !== 'Second'
) {
    throw new RuntimeException('Profile revision activation failed.');
}

$delivery = new ProvisioningDeliveryService(
    $credentials,
    $catalog,
    $provisioning,
    new ProvisioningTransportPolicy(true),
    [new PilotProbeAdapter()]
);
$artifact = $delivery->fetch(
    $deviceId,
    $issued->password,
    'http://localhost/v2/provision/'
);

if ($artifact->content !== "open-phonebook-v2-probe=revision-02\n") {
    throw new RuntimeException('Authenticated provisioning did not deliver the active profile.');
}

$oldPassword = $issued->password;
$rotated = $credentials->issue($deviceId);

if (
    $credentials->authenticate($deviceId, $oldPassword)
    || !$credentials->authenticate($deviceId, $rotated->password)
) {
    throw new RuntimeException('Device credential rotation failed.');
}

$management->transition($deviceId, DeviceLifecycleStatus::Suspended);
if ($credentials->authenticate($deviceId, $rotated->password)) {
    throw new RuntimeException('Suspended device must be denied.');
}

$credentials->revoke($deviceId);
if ($provisioning->credentialHash($deviceId) !== null) {
    throw new RuntimeException('Revocation did not delete the credential hash.');
}

echo "MariaDB v2 provisioning smoke passed.\n";
