<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;

/**
 * Read-only desired state. Never a deployable provisioning artifact.
 */
final readonly class ResolvedDeviceCallPlan
{
    /** @var list<string> */
    public array $destinationUris;
    public string $fingerprint;

    /**
     * @param list<string> $destinationUris
     */
    public function __construct(
        public DeviceIdentity $device,
        public int $unitId,
        array $destinationUris
    ) {
        if ($unitId < 1 || $destinationUris === [] || count($destinationUris) > 4) {
            throw new InvalidArgumentException('Invalid resolved call plan.');
        }

        $validated = [];

        foreach ($destinationUris as $uri) {
            $validated[] = (new DirectSipDestination($uri))->uri;
        }

        if (count(array_unique($validated)) !== count($validated)) {
            throw new InvalidArgumentException('Duplicate resolved call target.');
        }

        $this->destinationUris = $validated;
        $payload = json_encode(
            [$this->device->deviceId, $this->device->macAddress, $unitId, $validated],
            JSON_THROW_ON_ERROR
        );
        $this->fingerprint = hash('sha256', $payload);
    }
}
