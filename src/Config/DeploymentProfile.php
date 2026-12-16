<?php

declare(strict_types=1);

namespace OpenPhonebook\Config;

use InvalidArgumentException;

enum DeploymentProfile: string
{
    case SharedHosting = 'shared_hosting';
    case Appliance = 'appliance';

    public static function fromValue(mixed $value): self
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Deployment profile must be a string.'
            );
        }

        $profile = self::tryFrom($value);

        if ($profile === null) {
            throw new InvalidArgumentException(
                'Unsupported deployment profile: ' . $value
            );
        }

        return $profile;
    }
}
