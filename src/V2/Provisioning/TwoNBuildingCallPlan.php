<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

/**
 * Read-only desired state. It is NOT a manufacturer XML configuration.
 */
final readonly class TwoNBuildingCallPlan
{
    /**
     * @param list<array{unit_id: int, code: string, destinations: list<string>}> $entries
     * @param list<string> $blockers
     */
    public function __construct(
        public int $buildingId,
        public array $entries,
        public array $blockers
    ) {
    }

    public function isReadyForExportMapping(): bool
    {
        return $this->blockers === [];
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode(
            [$this->buildingId, $this->entries, $this->blockers],
            JSON_THROW_ON_ERROR
        ));
    }
}
