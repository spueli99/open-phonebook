<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;

/**
 * The ordered local SIP endpoints and optional external numbers of one apartment.
 * Local targets are rendered first. No PBX or telephony traffic is provided here.
 */
final readonly class UnitCallTargets
{
    /** @var list<DirectSipDestination> */
    public array $destinations;

    /** @var list<PhoneDestination> */
    public array $phoneDestinations;

    /**
     * @param list<DirectSipDestination> $destinations
     * @param list<PhoneDestination> $phoneDestinations
     */
    public function __construct(
        public int $unitId,
        array $destinations,
        array $phoneDestinations = []
    ) {
        $count = count($destinations) + count($phoneDestinations);
        if ($unitId < 1 || $count < 1 || $count > 4) {
            throw new InvalidArgumentException('A unit needs between one and four call targets.');
        }

        $unique = [];

        foreach ($destinations as $destination) {
            if (!$destination instanceof DirectSipDestination || isset($unique[$destination->uri])) {
                throw new InvalidArgumentException('Duplicate or invalid SIP destination for the same unit.');
            }
            $unique[$destination->uri] = true;
        }

        foreach ($phoneDestinations as $phone) {
            if (!$phone instanceof PhoneDestination || isset($unique[$phone->toTwoNPeer()])) {
                throw new InvalidArgumentException('Duplicate or invalid external phone destination.');
            }
            $unique[$phone->toTwoNPeer()] = true;
        }

        $this->destinations = array_values($destinations);
        $this->phoneDestinations = array_values($phoneDestinations);
    }
}
