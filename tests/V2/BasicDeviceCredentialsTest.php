<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use OpenPhonebook\V2\Provisioning\BasicDeviceCredentials;
use PHPUnit\Framework\TestCase;

final class BasicDeviceCredentialsTest extends TestCase
{
    private const ID = '12345678-1234-4123-8123-123456789abc';

    public function testNativeBasicAuthentication(): void
    {
        self::assertSame(
            ['username' => self::ID, 'password' => 'example-secret'],
            BasicDeviceCredentials::read([
                'PHP_AUTH_USER' => self::ID,
                'PHP_AUTH_PW' => 'example-secret',
            ])
        );
    }

    public function testAuthorizationHeaderFallback(): void
    {
        $header = 'Basic ' . base64_encode(self::ID . ':with:colon');

        self::assertSame(
            ['username' => self::ID, 'password' => 'with:colon'],
            BasicDeviceCredentials::read(['HTTP_AUTHORIZATION' => $header])
        );
    }

    public function testUnknownAuthorizationSchemeIsRejected(): void
    {
        self::assertNull(BasicDeviceCredentials::read([
            'HTTP_AUTHORIZATION' => 'Bearer abc',
        ]));
    }

    public function testInvalidEncodingIsRejected(): void
    {
        self::assertNull(BasicDeviceCredentials::read([
            'HTTP_AUTHORIZATION' => 'Basic ###',
        ]));
    }

    public function testOtherUsernamesAreRejected(): void
    {
        self::assertNull(BasicDeviceCredentials::read([
            'PHP_AUTH_USER' => 'admin',
            'PHP_AUTH_PW' => 'some-password',
        ]));
    }

    public function testEmptyPasswordIsRejected(): void
    {
        self::assertNull(BasicDeviceCredentials::read([
            'PHP_AUTH_USER' => self::ID,
            'PHP_AUTH_PW' => '',
        ]));
    }
}
