<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

enum CapabilityVerification: string
{
    case Documented = 'documented';
    case DeviceTested = 'device_tested';
}
