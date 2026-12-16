<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

interface UnitCallTargetRepositoryInterface
{
    public function findForUnit(int $unitId): ?UnitCallTargets;
}
