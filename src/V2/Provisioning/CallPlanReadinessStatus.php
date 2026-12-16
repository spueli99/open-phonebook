<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

enum CallPlanReadinessStatus: string
{
    case NoEligiblePlan = 'no_eligible_plan';
    case ModelUnverified = 'model_unverified';
    case CapabilityUnverified = 'capability_unverified';
    case VendorRendererUnavailable = 'vendor_renderer_unavailable';
    case ReadyForOfflineReview = 'ready_for_offline_review';
}
