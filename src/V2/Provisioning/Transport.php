<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

enum Transport: string
{
    case Http = 'http';
    case Https = 'https';
}
