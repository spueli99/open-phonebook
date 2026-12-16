<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;

final readonly class DirectSipDestination
{
    public string $uri;

    public function __construct(string $uri)
    {
        if (
            preg_match(
                '/^sip:([A-Za-z0-9._+-]{1,64})@([A-Za-z0-9.-]{1,253})(?::([0-9]{1,5}))?$/D',
                $uri,
                $matches
            ) !== 1
        ) {
            throw new InvalidArgumentException('Only simple direct SIP user@host URIs are supported.');
        }

        $host = $matches[2];

        if (
            str_starts_with($host, '.')
            || str_ends_with($host, '.')
            || str_contains($host, '..')
        ) {
            throw new InvalidArgumentException('Invalid direct SIP destination host.');
        }

        if (isset($matches[3])) {
            $port = (int) $matches[3];

            if ($port < 1 || $port > 65535) {
                throw new InvalidArgumentException('Invalid SIP port.');
            }
        }

        $this->uri = $uri;
    }
}
