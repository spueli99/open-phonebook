<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use OpenPhonebook\V2\Telephony\ResolvedDeviceCallPlan;

/**
 * A firmware-specific, independently tested declaration, not a file renderer.
 */
interface VendorCallPlanReadinessInterface
{
    public function supports(ResolvedDeviceCallPlan $plan, string $firmwareProfile): bool;
}
