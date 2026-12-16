<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

final readonly class ProvisioningTransportPolicy
{
    public function __construct(private bool $allowHttp = false)
    {
    }

    public function permits(Transport $transport): bool
    {
        return $transport === Transport::Https || $this->allowHttp;
    }
}
