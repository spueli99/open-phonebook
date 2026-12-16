<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use OpenPhonebook\V2\Devices\DeviceIdentity;

interface TelephonyAdapterInterface
{
    public function mode(): TelephonyMode;

    /**
     * Resolve desired call destinations without device-specific serialization.
     *
     * @param list<string> $destinationUris
     * @return list<string>
     */
    public function resolveDestinations(DeviceIdentity $device, array $destinationUris): array;
}
