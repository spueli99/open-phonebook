<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

interface DeviceEnrollmentPolicyRepositoryInterface
{
    public function allowsAutoApproval(string $modelId): bool;

    public function setAutoApproval(
        string $modelId,
        bool $enabled,
        int $actorUserId
    ): void;
}
