<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceIdentity;

final class DirectSipTelephonyAdapter implements TelephonyAdapterInterface
{
    public function mode(): TelephonyMode
    {
        return TelephonyMode::DirectSip;
    }

    public function resolveDestinations(DeviceIdentity $device, array $destinationUris): array
    {
        if ($destinationUris === [] || count($destinationUris) > 4) {
            throw new InvalidArgumentException('One to four direct SIP destinations are required.');
        }

        $validated = [];

        foreach ($destinationUris as $uri) {
            $destination = new DirectSipDestination($uri);

            if (in_array($destination->uri, $validated, true)) {
                throw new InvalidArgumentException('Duplicate direct SIP destination.');
            }

            $validated[] = $destination->uri;
        }

        return $validated;
    }
}
