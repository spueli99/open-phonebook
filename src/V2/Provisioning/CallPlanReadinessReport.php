<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

/**
 * Non-secret summary for system administrators, never a provisioning artifact.
 */
final readonly class CallPlanReadinessReport
{
    public function __construct(
        public CallPlanReadinessStatus $status,
        public int $destinationCount = 0,
        public ?string $fingerprint = null
    ) {
    }
}
