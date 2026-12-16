<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

enum DeviceLifecycleStatus: string
{
    case Registered = 'registered';
    case Approved = 'approved';
    case Suspended = 'suspended';
    case Retired = 'retired';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Registered => $next === self::Approved || $next === self::Retired,
            self::Approved => $next === self::Suspended || $next === self::Retired,
            self::Suspended => $next === self::Approved || $next === self::Retired,
            self::Retired => false,
        };
    }
}
