<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Provisioning\ProvisioningRequest;
use OpenPhonebook\V2\Provisioning\Transport;
use PHPUnit\Framework\TestCase;

final class ProvisioningRequestTest extends TestCase
{
    public function testHttpCanBeUsedDuringControlledTransition(): void
    {
        $request = new ProvisioningRequest('device-01', 'rev-01', 'http://phonebook.local/provision/');

        self::assertSame(Transport::Http, $request->transport);
    }

    public function testHttpsUsesTheSameContract(): void
    {
        $request = new ProvisioningRequest('device-01', 'rev-02', 'https://phonebook.local/provision/');

        self::assertSame(Transport::Https, $request->transport);
    }

    public function testFtpIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProvisioningRequest('device-01', 'rev-02', 'ftp://phonebook.local/');
    }

    public function testCredentialsInUrlAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProvisioningRequest('device-01', 'rev-02', 'https://user:secret@phonebook.local/');
    }

    public function testFragmentIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProvisioningRequest('device-01', 'rev-02', 'https://phonebook.local/provision/#secret');
    }
}
