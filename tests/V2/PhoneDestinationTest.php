<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Telephony\DirectSipDestination;
use OpenPhonebook\V2\Telephony\PhoneDestination;
use OpenPhonebook\V2\Telephony\UnitCallTargets;
use PHPUnit\Framework\TestCase;

final class PhoneDestinationTest extends TestCase
{
    public function testRenders2NOutgoingLinePeer(): void
    {
        $phone = new PhoneDestination('+4915112345678', 2);
        self::assertSame('+4915112345678/S2', $phone->toTwoNPeer());

        $plan = new UnitCallTargets(8, [
            new DirectSipDestination('sip:we08@10.30.8.10'),
        ], [$phone]);

        self::assertCount(1, $plan->destinations);
        self::assertCount(1, $plan->phoneDestinations);
    }

    public function testAllowsExternalOnlyWithoutCreatingFakeSipAddress(): void
    {
        $plan = new UnitCallTargets(8, [], [new PhoneDestination('0215912345', 2)]);
        self::assertSame([], $plan->destinations);
        self::assertSame('0215912345/S2', $plan->phoneDestinations[0]->toTwoNPeer());
    }

    public function testRejectsInvalidPhoneAndAccount(): void
    {
        foreach ([['+49 (0) 211', 2], ['112', 1], ['abc', 2], ['12345', 5]] as $invalid) {
            $rejected = false;
            try {
                new PhoneDestination($invalid[0], $invalid[1]);
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            self::assertTrue($rejected, 'Invalid telephone target was accepted.');
        }
    }

    public function testRejectsMoreThanFourCombinedTargets(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new UnitCallTargets(8, [
            new DirectSipDestination('sip:a@10.30.8.10'),
            new DirectSipDestination('sip:b@10.30.8.11'),
            new DirectSipDestination('sip:c@10.30.8.12'),
        ], [
            new PhoneDestination('0215912345', 2),
            new PhoneDestination('015123456789', 2),
        ]);
    }
}
