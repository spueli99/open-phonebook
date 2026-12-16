<?php

declare(strict_types=1);

namespace OpenPhonebook\Audit;

enum AuditTargetType: string
{
    case User = 'user';
    case Invitation = 'invitation';
    case Unit = 'unit';
    case Building = 'building';
    case System = 'system';
}
