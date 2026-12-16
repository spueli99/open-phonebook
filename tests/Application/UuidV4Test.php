<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\Application;

use OpenPhonebook\Application\UuidV4;
use PHPUnit\Framework\TestCase;

final class UuidV4Test extends TestCase
{
    public function testGeneratesRfc4122Version4Identifiers(): void
    {
        $first = UuidV4::generate();
        $second = UuidV4::generate();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-'
            . '[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $first
        );
        self::assertNotSame($first, $second);
    }
}
