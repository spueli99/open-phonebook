<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Devices;

enum DeviceCapability: string
{
    case Audio = 'audio';
    case Video = 'video';
    case VideoPreview = 'video_preview';
    case DoorUnlock = 'door_unlock';
    case AddressBook = 'address_book';
    case MultipleCallTargets = 'multiple_call_targets';
    case HttpProvisioning = 'http_provisioning';
    case HttpsProvisioning = 'https_provisioning';
    case DirectSip = 'direct_sip';
    case PbxSip = 'pbx_sip';
}
