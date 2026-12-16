<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use InvalidArgumentException;

final readonly class ProvisioningArtifact
{
    public function __construct(
        public string $content,
        public string $contentType,
        public string $configurationRevision
    ) {
        if ($contentType === '' || $configurationRevision === '') {
            throw new InvalidArgumentException('Content type and revision are required.');
        }
    }
}
