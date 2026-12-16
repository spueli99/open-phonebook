<?php

declare(strict_types=1);

namespace OpenPhonebook\Audit;

enum AuditEventType: string
{
    case UserActivated = 'user.activated';
    case UserDeactivated = 'user.deactivated';
    case UserRoleChanged = 'user.role_changed';
    case InvitationCreated = 'invitation.created';
    case InvitationAccepted = 'invitation.accepted';
    case InvitationRenewed = 'invitation.renewed';
    case InvitationRevoked = 'invitation.revoked';
    case UnitCallPlanSaved = 'unit.call_plan_saved';
    case UnitCallPlanCleared = 'unit.call_plan_cleared';
    case DeviceEnrollmentPolicyChanged = 'device.enrollment_policy_changed';
    case DeviceBatchEnrolled = 'device.batch_enrolled';
    case DeviceEnrolled = 'device.enrolled';
    case DeviceCapabilityVerified = 'device.capability_verified';
}
