<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

interface DeviceEnrollmentPolicyRepositoryInterface
{
    public function allowsAutoApproval(int $buildingId, string $modelId): bool;

    public function setAutoApproval(
        int $buildingId,
        string $modelId,
        bool $enabled,
        int $actorUserId
    ): void;
}
