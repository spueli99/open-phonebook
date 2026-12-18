<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use RuntimeException;

/**
 * Offline-only editor for an existing 2N IP Verso 2.0 XML backup.
 *
 * The source XML is a credential-bearing backup, NOT a public template.
 * It must never be logged or served by a provisioning endpoint.
 * Only existing WE directory entries and their Calling positions are changed.
 */
final class TwoNVerso2OfflineDirectoryEditor
{
    /**
     * @param array<string, list<string>> $peersByUnit Map of e.g. WE07 => device-specific 2N Peer values.
     */
    public function render(string $originalXml, array $peersByUnit, ?string $expectedDeviceName = null): string
    {
        if ($originalXml === '' || strlen($originalXml) > 2_000_000) {
            throw new InvalidArgumentException('Invalid 2N backup size.');
        }

        if ($peersByUnit === []) {
            throw new InvalidArgumentException('No apartment call targets provided.');
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = true;
        $document->formatOutput = false;

        // Never allow external entities, DOCTYPE, or network access.
        if (stripos($originalXml, '<!DOCTYPE') !== false || stripos($originalXml, '<!ENTITY') !== false) {
            throw new InvalidArgumentException('DTD and entity declarations are forbidden.');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            if (!$document->loadXML($originalXml, LIBXML_NONET)) {
                throw new InvalidArgumentException('Invalid XML backup.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if ($document->documentElement?->tagName !== 'DeviceDatabase') {
            throw new InvalidArgumentException('Unexpected 2N backup root.');
        }

        $xpath = new DOMXPath($document);
        if ($expectedDeviceName !== null) {
            $actualName = $xpath->evaluate('string(/DeviceDatabase/WebServer/DeviceName)');
            if (!is_string($actualName) || $actualName !== $expectedDeviceName) {
                throw new InvalidArgumentException('Backup does not match the selected door station.');
            }
        }
        $entries = $xpath->query('/DeviceDatabase/Directory/User');
        if ($entries === false || $entries->length === 0) {
            throw new InvalidArgumentException('No existing 2N directory entries found.');
        }

        /** @var array<string, DOMElement> $existing */
        $existing = [];
        foreach ($entries as $entry) {
            if (!$entry instanceof DOMElement) {
                continue;
            }

            $nameElement = $this->directChild($entry, 'Name');
            $name = $nameElement === null ? '' : $nameElement->textContent;
            if (isset($existing[$name])) {
                throw new InvalidArgumentException('Duplicate directory entry name.');
            }
            $existing[$name] = $entry;
        }

        foreach ($peersByUnit as $unit => $peers) {
            if (preg_match('/^WE[0-9]{2}$/D', $unit) !== 1) {
                throw new InvalidArgumentException('Invalid unit identifier.');
            }
            if (!isset($existing[$unit])) {
                throw new InvalidArgumentException('Apartment missing from 2N backup: ' . $unit);
            }
            if (
                count($peers) < 1
                || count($peers) > 4
                || count(array_unique($peers)) !== count($peers)
            ) {
                throw new InvalidArgumentException('Each apartment requires one to four distinct call targets.');
            }

            foreach ($peers as $peer) {
                if (!$this->isSafePeer($peer)) {
                    throw new InvalidArgumentException('Invalid 2N peer target.');
                }

                if (preg_match('~^\\+?[0-9]{3,20}/S([2-4])$~D', $peer, $matchedAccount) === 1) {
                    $sipIndex = (int) $matchedAccount[1] - 1;
                    $enabled = $xpath->evaluate(
                        'string(/DeviceDatabase/Phone/Sip[@At="' . $sipIndex . '"]/Enabled)'
                    );
                    if ($enabled !== '1') {
                        throw new InvalidArgumentException('External call references a disabled 2N SIP account.');
                    }
                }
            }

            $entry = $existing[$unit];
            $calling = $this->directChild($entry, 'Calling');
            if ($calling === null) {
                $calling = $document->createElement('Calling');
                $entry->appendChild($calling);
            }
            while ($calling->firstChild !== null) {
                $calling->removeChild($calling->firstChild);
            }

            foreach ($peers as $index => $peer) {
                $position = $document->createElement('Position');
                $position->setAttribute('At', (string) $index);
                $position->appendChild($document->createElement('Peer', $peer));
                $calling->appendChild($position);
            }
        }

        $xml = $document->saveXML();
        if (!is_string($xml)) {
            throw new RuntimeException('Unable to serialize 2N backup.');
        }

        return $xml;
    }

    private function directChild(DOMElement $parent, string $tag): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === $tag) {
                return $child;
            }
        }
        return null;
    }

    /**
     * The legacy fixture contains both local 2N peers and PSTN/SIP-account peers.
     * Enforce strict character rules; profile-level account verification happens separately.
     */
    private function isSafePeer(string $peer): bool
    {
        return strlen($peer) <= 160
            && (
                preg_match('~^sip:[A-Za-z0-9._+@:-]{1,125}(?:/[1-4])?$~D', $peer) === 1
                || preg_match('~^\\+?[0-9]{3,20}/S[1-4]$~D', $peer) === 1
            );
    }
}
