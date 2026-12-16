<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

enum TelephonyMode: string
{
    case DirectSip = 'direct_sip';
    case Pbx = 'pbx';
}
