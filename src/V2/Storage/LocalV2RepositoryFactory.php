<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Storage;

use OpenPhonebook\V2\Admin\AdminOverviewRepositoryInterface;
use OpenPhonebook\V2\Admin\MariaDbAdminOverviewRepository;
use OpenPhonebook\V2\Admin\SqliteAdminOverviewRepository;
use OpenPhonebook\V2\Devices\DeviceCatalogRepositoryInterface;
use OpenPhonebook\V2\Devices\DeviceEnrollmentPolicyRepositoryInterface;
use OpenPhonebook\V2\Devices\MariaDbDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\MariaDbDeviceEnrollmentPolicyRepository;
use OpenPhonebook\V2\Devices\SqliteDeviceCatalogRepository;
use OpenPhonebook\V2\Devices\SqliteDeviceEnrollmentPolicyRepository;
use OpenPhonebook\V2\Telephony\MariaDbUnitCallTargetRepository;
use OpenPhonebook\V2\Provisioning\ProvisioningRepositoryInterface;
use OpenPhonebook\V2\Provisioning\MariaDbProvisioningRepository;
use OpenPhonebook\V2\Provisioning\SqliteProvisioningRepository;
use OpenPhonebook\V2\Telephony\SqliteUnitCallTargetRepository;
use PDO;

final readonly class LocalV2RepositoryFactory
{
    public function __construct(private PDO $database)
    {
    }

    public function catalog(): DeviceCatalogRepositoryInterface
    {
        return $this->isSqlite()
            ? new SqliteDeviceCatalogRepository($this->database)
            : new MariaDbDeviceCatalogRepository($this->database);
    }

    public function policies(): DeviceEnrollmentPolicyRepositoryInterface
    {
        return $this->isSqlite()
            ? new SqliteDeviceEnrollmentPolicyRepository($this->database)
            : new MariaDbDeviceEnrollmentPolicyRepository($this->database);
    }

    public function callTargets(): MariaDbUnitCallTargetRepository|SqliteUnitCallTargetRepository
    {
        return $this->isSqlite()
            ? new SqliteUnitCallTargetRepository($this->database)
            : new MariaDbUnitCallTargetRepository($this->database);
    }

    public function provisioning(): ProvisioningRepositoryInterface
    {
        return $this->isSqlite()
            ? new SqliteProvisioningRepository($this->database)
            : new MariaDbProvisioningRepository($this->database);
    }

    public function overview(): AdminOverviewRepositoryInterface
    {
        return $this->isSqlite()
            ? new SqliteAdminOverviewRepository($this->database)
            : new MariaDbAdminOverviewRepository($this->database);
    }

    private function isSqlite(): bool
    {
        return $this->database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    }
}
