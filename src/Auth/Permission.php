<?php

declare(strict_types=1);

namespace OpenPhonebook\Auth;

enum Permission: string
{
    case ManageUsers = 'manage_users';
    case ManageProvisioning = 'manage_provisioning';
    case InviteUsers = 'invite_users';
    case ViewOperations = 'view_operations';
    case ViewAudit = 'view_audit';
}
