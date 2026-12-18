<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use InvalidArgumentException;
use OpenPhonebook\V2\Provisioning\TwoNEncryptedTemplateVault;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TwoNEncryptedTemplateVaultTest extends TestCase
{
    private const DOOR_ID = '123e4567-e89b-42d3-a456-426614174000';

    private const XML = <<<'XML'
<?xml version="1.0"?>
<DeviceDatabase Version="48">
  <WebServer><DeviceName>WEG-Intercom-H05</DeviceName></WebServer>
  <Directory><User><Name>WE07</Name><Calling/></User></Directory>
  <AccessControl><Secret>DO-NOT-EXPOSE</Secret></AccessControl>
</DeviceDatabase>
XML;

    public function testEncryptedTemplateIsDeviceScopedAndNotPlaintext(): void
    {
        $base = sys_get_temp_dir() . '/two-n-vault-' . bin2hex(random_bytes(6));
        $vault = new TwoNEncryptedTemplateVault($base, str_repeat('secret-key-material', 4));

        try {
            $vault->store(self::DOOR_ID, 'WEG-Intercom-H05', self::XML);
            self::assertTrue($vault->exists(self::DOOR_ID));
            self::assertSame(self::XML, $vault->load(self::DOOR_ID, 'WEG-Intercom-H05'));

            $ciphertext = file_get_contents($base . '/' . self::DOOR_ID . '.enc');
            self::assertIsString($ciphertext);
            self::assertStringNotContainsString('DO-NOT-EXPOSE', $ciphertext);
            self::assertSame(0600, fileperms($base . '/' . self::DOOR_ID . '.enc') & 0777);

            $rejected = false;
            try {
                $vault->load('123e4567-e89b-42d3-a456-426614174001', 'WEG-Intercom-H05');
            } catch (RuntimeException) {
                $rejected = true;
            }
            self::assertTrue($rejected);
        } finally {
            if (is_dir($base)) {
                foreach (glob($base . '/*') ?: [] as $file) {
                    unlink($file);
                }
                rmdir($base);
            }
        }
    }

    public function testRejectsWrongDoorAndDoctype(): void
    {
        $vault = new TwoNEncryptedTemplateVault(
            sys_get_temp_dir() . '/not-created-' . bin2hex(random_bytes(6)),
            str_repeat('secret-key-material', 4)
        );

        $invalidCases = [
            ['Other door', self::XML],
            ['WEG-Intercom-H05', '<!DOCTYPE x><DeviceDatabase/>'],
        ];
        foreach ($invalidCases as $invalid) {
            $rejected = false;
            try {
                $vault->store(self::DOOR_ID, $invalid[0], $invalid[1]);
            } catch (InvalidArgumentException) {
                $rejected = true;
            }
            self::assertTrue($rejected);
        }
    }
}
