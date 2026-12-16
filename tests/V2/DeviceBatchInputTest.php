<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Devices\DeviceBatchInput;
use PHPUnit\Framework\TestCase;

final class DeviceBatchInputTest extends TestCase
{
    public function testParsesRowsAndCanonicalizesMacAddresses(): void
    {
        $entries = DeviceBatchInput::parse(
            "WE08;AA:BB:CC:DD:EE:01;Innenstation 08\n"
            . "-;aa-bb-cc-dd-ee-02;Door station"
        );

        self::assertCount(2, $entries);
        self::assertSame('aabbccddee01', $entries[0]['mac_address']);
        self::assertSame('WE08', $entries[0]['unit_code']);
        self::assertSame('Innenstation 08', $entries[0]['display_name']);
        self::assertSame('-', $entries[1]['unit_code']);
    }

    public function testAcceptsTabSeparatedSpreadsheetPaste(): void
    {
        $entries = DeviceBatchInput::parse("WE08\tAA:BB:CC:DD:EE:01\tPhone 08");
        self::assertSame('WE08', $entries[0]['unit_code']);
        self::assertSame('aabbccddee01', $entries[0]['mac_address']);
    }

    public function testRejectsDuplicateMacEvenWithDifferentNotation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeviceBatchInput::parse(
            "WE08;AA:BB:CC:DD:EE:01;Phone A\n"
            . "WE09;aabbccddee01;Phone B"
        );
    }

    public function testRejectsIncorrectColumnCount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DeviceBatchInput::parse('WE08;AA:BB:CC:DD:EE:01');
    }

    public function testRejectsUnboundedInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DeviceBatchInput::parse(str_repeat('A', 24577));
    }

    public function testRejectsControlCharactersInNames(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DeviceBatchInput::parse("WE08;AA:BB:CC:DD:EE:01;Phone\tAdmin");
    }
}
