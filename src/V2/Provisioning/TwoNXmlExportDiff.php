<?php

declare(strict_types=1);

namespace OpenPhonebook\V2\Provisioning;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use RuntimeException;

/**
 * Compares two local, untrusted 2N XML exports without printing their values.
 * Never uploads configuration, stores secrets or modifies a physical device.
 */
final class TwoNXmlExportDiff
{
    private const MAX_BYTES = 1048576;
    private const MAX_ELEMENTS = 10000;
    private const MAX_CHANGES = 2000;

    /**
     * @return list<array{path: string, change: string}>
     */
    public function compare(string $before, string $after): array
    {
        $old = $this->leafIndex($before);
        $new = $this->leafIndex($after);
        $paths = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($paths, SORT_STRING);
        $changed = [];

        foreach ($paths as $path) {
            if (!array_key_exists($path, $old)) {
                $changed[] = ['path' => $path, 'change' => 'added'];
            } elseif (!array_key_exists($path, $new)) {
                $changed[] = ['path' => $path, 'change' => 'removed'];
            } elseif (!hash_equals($old[$path], $new[$path])) {
                $changed[] = ['path' => $path, 'change' => 'changed'];
            }

            if (count($changed) > self::MAX_CHANGES) {
                throw new RuntimeException('Too many XML changes to review safely.');
            }
        }

        return $changed;
    }

    /**
     * Values are hashed only within this function invocation; never returned.
     *
     * @return array<string, string>
     */
    private function leafIndex(string $xml): array
    {
        if (
            $xml === '' || strlen($xml) > self::MAX_BYTES
            || str_contains($xml, "\0")
            || preg_match('/<!\\s*(?:DOCTYPE|ENTITY)\\b/i', $xml) === 1
        ) {
            throw new InvalidArgumentException('Oversized or unsafe XML export.');
        }

        $oldState = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument();

            if (
                !$document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)
                || $document->doctype !== null
                || $document->documentElement === null
                || $document->documentElement->tagName !== 'DeviceDatabase'
            ) {
                throw new InvalidArgumentException('Malformed or forbidden XML export.');
            }

            if ($document->getElementsByTagName('*')->length > self::MAX_ELEMENTS) {
                throw new InvalidArgumentException('XML export exceeds structural limit.');
            }

            $out = [];
            $this->visit($document->documentElement, '', $out);

            return $out;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($oldState);
        }
    }

    /**
     * @param array<string, string> $index
     */
    private function visit(DOMElement $element, string $parent, array &$index): void
    {
        $position = 1;

        for ($sibling = $element->previousSibling; $sibling !== null; $sibling = $sibling->previousSibling) {
            if ($sibling instanceof DOMElement && $sibling->tagName === $element->tagName) {
                $position++;
            }
        }

        $path = $parent . '/' . $element->tagName . '[' . $position . ']';
        $hasChildren = false;

        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $hasChildren = true;
                $this->visit($child, $path, $index);
            }
        }

        if (!$hasChildren) {
            $index[$path] = hash('sha256', $element->textContent);
        }

        if ($element->hasAttributes()) {
            foreach ($element->attributes as $attribute) {
                $index[$path . '/@' . $attribute->name] = hash('sha256', $attribute->value);
            }
        }
    }
}
