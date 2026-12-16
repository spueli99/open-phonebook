<?php

declare(strict_types=1);

namespace OpenPhonebook\Application;

enum ModuleId: string
{
    case Phonebook = 'phonebook';
    case Locations = 'locations';
    case Devices = 'devices';
    case Telephony = 'telephony';
    case Provisioning = 'provisioning';
    case Notifications = 'notifications';
    case Operations = 'operations';
    case GoogleContacts = 'google_contacts';
    case WebPush = 'web_push';
    case MonitorIntegration = 'monitor_integration';
}
