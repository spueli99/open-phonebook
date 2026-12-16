<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Telephony;

use InvalidArgumentException;

final readonly class UnitCallTargets
{
    /** @var list<DirectSipDestination> */
    public array $destinations;

    /**
     * @param list<DirectSipDestination> $destinations
     */
    public function __construct(
        public int $unitId,
        array $destinations
    ) {
        if ($unitId < 1 || $destinations === [] || count($destinations) > 4) {
            throw new InvalidArgumentException('A unit needs between one and four SIP destinations.');
        }

        $unique = [];

        foreach ($destinations as $destination) {
            if (isset($unique[$destination->uri])) {
                throw new InvalidArgumentException('Duplicate SIP destination for the same unit.');
            }

            $unique[$destination->uri] = true;
        }

        $this->destinations = $destinations;
    }
}
