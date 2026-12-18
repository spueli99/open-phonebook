<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;

/**
 * An external PSTN destination. Calls require an independently configured
 * outgoing SIP account on the physical door station.
 */
final readonly class PhoneDestination
{
    public string $number;

    public function __construct(string $number, public int $sipAccount = 2)
    {
        $number = trim($number);
        if (
            preg_match('/^\+?[0-9]{3,20}$/D', $number) !== 1
            || $sipAccount < 2
            || $sipAccount > 4
        ) {
            throw new InvalidArgumentException('Invalid external phone number or SIP account.');
        }
        $this->number = $number;
    }

    /**
     * Native 2N peer format found in the IP Verso 2.0 firmware 4.0 export.
     */
    public function toTwoNPeer(): string
    {
        return $this->number . '/S' . $this->sipAccount;
    }
}
