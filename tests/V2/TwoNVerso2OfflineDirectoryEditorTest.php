<?php

declare(strict_types=1);

use OpenPhonebook\V2\Provisioning\TwoNVerso2OfflineDirectoryEditor;

require_once __DIR__ . '/../../src/V2/Provisioning/TwoNVerso2OfflineDirectoryEditor.php';

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$fixture = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<DeviceDatabase Version="48">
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

$editor = new TwoNVerso2OfflineDirectoryEditor();
$output = $editor->render($fixture, [
    'WE07' => ['sip:we07@10.30.7.10', '015209000000/S2'],
    'WE08' => ['sip:we08@10.30.8.10'],
]);

$doc = new DOMDocument();
$check($doc->loadXML($output), 'Generated XML must parse.');
$xpath = new DOMXPath($doc);

$check(
    $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE07"]/Calling/Position[@At="0"]/Peer)')
        === 'sip:we07@10.30.7.10',
    'First call target.'
);
$check(
    $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE07"]/Calling/Position[@At="1"]/Peer)')
        === '015209000000/S2',
    'Second call target.'
);
$check(
    $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE07"]/Access/Pin)')
        === 'KEEP-UNCHANGED',
    'Door access unchanged.'
);
$check(
    $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="DHL Postzustellung"]/Access/Pin)')
        === 'KEEP-DHL',
    'Other users unchanged.'
);
$check(
    $xpath->evaluate('string(/DeviceDatabase/Directory/User[Name="WE08"]/Buttons)') === '2',
    'Button mapping unchanged.'
);
$check(
    $xpath->evaluate('string(/DeviceDatabase/Network/Ipv4/DhcpEnabled)') === '1',
    'Network unchanged.'
);

$invalidCases = [
    ['WE09' => ['sip:we09@10.30.9.10']],
    ['WE07' => ['bad peer']],
    ['WE07' => ['sip:we07@10.30.7.10', 'sip:we07@10.30.7.10']],
    ['WE07' => []],
    ['WE07' => ['0215912345/S3']],
    ['WE07' => ['sip:we07@10.30.7.10', 'sip:a@b', 'sip:c@d', 'sip:e@f', 'sip:g@h']],
];

foreach ($invalidCases as $invalid) {
    $rejected = false;
    try {
        $editor->render($fixture, $invalid);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    $check($rejected, 'Invalid call-target plan must be rejected.');
}

$rejected = false;
try {
    $editor->render(
        '<!DOCTYPE root [<!ENTITY x SYSTEM "file:///etc/passwd">]><DeviceDatabase/>',
        ['WE07' => ['sip:a@b']]
    );
} catch (InvalidArgumentException) {
    $rejected = true;
}
$check($rejected, 'External entities must be rejected.');

echo "2N offline XML directory editor: PASS\n";
