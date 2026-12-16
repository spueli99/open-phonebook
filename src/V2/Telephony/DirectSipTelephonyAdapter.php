<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use OpenPhonebook\V2\Devices\DeviceIdentity;

final class DirectSipTelephonyAdapter implements TelephonyAdapterInterface
{
    public function mode(): TelephonyMode
    {
        return TelephonyMode::DirectSip;
    }

    public function resolveDestinations(DeviceIdentity $device, array $destinationUris): array
    {
        $validated = [];

        foreach ($destinationUris as $uri) {
            $validated[] = new DirectSipDestination($uri);
        }

        $targets = new UnitCallTargets(1, $validated);

        return array_map(
            static fn (DirectSipDestination $target): string => $target->uri,
            $targets->destinations
        );
    }
}
