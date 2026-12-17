<?php

declare(strict_types=1);

namespace OpenPhonebook\Tests\V2;

use DOMDocument;
use DOMXPath;
use InvalidArgumentException;
use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TwoNVerso2OfflineDirectoryEditorTest extends TestCase
{
    private const FIXTURE = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<DeviceDatabase Version="48">
  <WebServer><DeviceName>WEG-Intercom-H05</DeviceName></WebServer>
  <Network><Ipv4><DhcpEnabled>1</DhcpEnabled></Ipv4></Network>
  <Phone><Sip At="1"><Enabled>1</Enabled></Sip></Phone>
  <Directory>
    <User At="0">
      <Uuid>keep-uuid</Uuid>
      <Name>WE07</Name>
      <Buttons>1</Buttons>
      <Calling><Position At="0"><Peer>sip:old.example/1</Peer></Position></Calling>
      <Access><Pin>KEEP-UNCHANGED</Pin></Access>
    </User>
    <User At="1">
      <Name>WE08</Name>
      <Buttons>2</Buttons>
      <Calling><Position At="0"><Peer>sip:old2.example/1</Peer></Position></Calling>
    </User>
    <User At="2">
      <Name>DHL Postzustellung</Name>
      <Access><Pin>KEEP-DHL</Pin></Access>
    </User>
  </Directory>
</DeviceDatabase>
XML;

    public function testChangesOnlyApartmentCallTargets(): void
    {
        $xml = (new TwoNVerso2OfflineDirectoryEditor())->render(self::FIXTURE, [
            'WE07' => ['sip:we07@10.30.7.10', '015209000000/S2'],
            'WE08' => ['sip:we08@10.30.8.10'],
        ], 'WEG-Intercom-H05');

        $document = new DOMDocument();
        self::assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);

        self::assertSame(
            'sip:we07@10.30.7.10',
            $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE07"]/Calling/Position[@At="0"]/Peer)')
        );
        self::assertSame(
            '015209000000/S2',
            $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE07"]/Calling/Position[@At="1"]/Peer)')
        );
        self::assertSame(
            'KEEP-UNCHANGED',
            $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE07"]/Access/Pin)')
        );
        self::assertSame(
            'KEEP-DHL',
            $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="DHL Postzustellung"]/Access/Pin)')
        );
        self::assertSame(
            '2',
            $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE08"]/Buttons)')
        );
        self::assertSame(
            '1',
            $xpath->evaluate('string(/DeviceDatabase/Network/Ipv4/DhcpEnabled)')
        );
    }

    /**
     * @param array<string,list<string>> $invalid
     */
    #[DataProvider('invalidPeerPlans')]
    public function testRejectsUnsafeCallPlans(array $invalid): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new TwoNVerso2OfflineDirectoryEditor())->render(self::FIXTURE, $invalid);
    }

    /**
     * @return iterable<string,array{array<string,list<string>>}>
     */
    public static function invalidPeerPlans(): iterable
    {
        yield 'nonexistent apartment' => [['WE09' => ['sip:we09@10.30.9.10']]];
        yield 'malformed peer' => [['WE07' => ['bad peer']]];
        yield 'duplicate peer' => [[
            'WE07' => ['sip:we07@10.30.7.10', 'sip:we07@10.30.7.10'],
        ]];
        yield 'no destinations' => [['WE07' => []]];
        yield 'too many destinations' => [[
            'WE07' => ['sip:a@b', 'sip:c@d', 'sip:e@f', 'sip:g@h', 'sip:i@j'],
        ]];
        yield 'disabled SIP account' => [['WE07' => ['0215912345/S3']]];
    }

    public function testRejectsExternalEntities(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new TwoNVerso2OfflineDirectoryEditor())->render(
            '<!DOCTYPE root [<!ENTITY x SYSTEM "file:///etc/passwd">]><DeviceDatabase/>',
            ['WE07' => ['sip:a@b']]
        );
    }

    public function testRejectsWrongDoorBackup(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new TwoNVerso2OfflineDirectoryEditor())->render(
            self::FIXTURE,
            ['WE07' => ['sip:a@b']],
            'WEG-Intercom-H09'
        );
    }
}
