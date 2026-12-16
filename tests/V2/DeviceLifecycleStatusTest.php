<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Devices\DeviceLifecycleStatus;
use PHPUnit\Framework\TestCase;

final class DeviceLifecycleStatusTest extends TestCase
{
    public function testApprovalAndSuspensionTransitions(): void
    {
        self::assertTrue(DeviceLifecycleStatus::Registered->canTransitionTo(DeviceLifecycleStatus::Approved));
        self::assertTrue(DeviceLifecycleStatus::Approved->canTransitionTo(DeviceLifecycleStatus::Suspended));
        self::assertTrue(DeviceLifecycleStatus::Suspended->canTransitionTo(DeviceLifecycleStatus::Approved));
        self::assertFalse(DeviceLifecycleStatus::Registered->canTransitionTo(DeviceLifecycleStatus::Suspended));
        self::assertFalse(DeviceLifecycleStatus::Approved->canTransitionTo(DeviceLifecycleStatus::Registered));
    }

    public function testRetirementIsTerminal(): void
    {
        foreach (DeviceLifecycleStatus::cases() as $status) {
            self::assertFalse(DeviceLifecycleStatus::Retired->canTransitionTo($status));
        }

        self::assertTrue(DeviceLifecycleStatus::Registered->canTransitionTo(DeviceLifecycleStatus::Retired));
    }

    public function testSelfTransitionsAreRejected(): void
    {
        foreach (DeviceLifecycleStatus::cases() as $status) {
            self::assertFalse($status->canTransitionTo($status));
        }
    }
}
