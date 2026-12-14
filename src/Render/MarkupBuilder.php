<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Render;

use Se7enxweb\ExpImageVariationsBundle\VariationSet\FormatSupport;

/**
 * Turns generated variations into <img srcset> or <picture> markup.
 *
 * Pure string work: no platform services, so it is tested on its own.
 * Every attribute value is escaped here; callers pass plain text.
 */
class MarkupBuilder
{
    /**
     * @param array<int, array{uri: string, width: int, height: int}> $candidates
     */
    public static function srcset(array $candidates): string
    {
        $seen = [];
        $parts = [];
        foreach (self::sortByWidth($candidates) as $candidate) {
            $width = (int) $candidate['width'];
            if ($width < 1 || isset($seen[$width])) {
                // equal widths (a small original that was not upscaled) add nothing
                continue;
            }
            $seen[$width] = true;
            $parts[] = self::urlForSrcset($candidate['uri']) . ' ' . $width . 'w';
        }

        return implode(', ', $parts);
    }

    /**
     * @param array<string, array<int, array{uri: string, width: int, height: int}>> $sources
     *        '' => the variations in the original format, 'avif' / 'webp' => derived ones
     * @param array{uri: string, width: int, height: int} $default the img src
     * @param array<string, scalar|null> $attributes img attributes (alt, class, loading ...); null drops one
     */
    public static function build(array $sources, array $default, string $sizes, array $attributes, bool $picture): string
    {
        $img = [
            'src' => $default['uri'],
            'srcset' => isset($sources['']) ? self::srcset($sources['']) : '',
            'sizes' => $sizes,
            'width' => (int) $default['width'] > 0 ? (string) (int) $default['width'] : null,
            'height' => (int) $default['height'] > 0 ? (string) (int) $default['height'] : null,
        ];
        foreach ($attributes as $name => $value) {
            $img[$name] = $value;
        }
        if (!array_key_exists('alt', $img) || $img['alt'] === null) {
            // alt is required; an empty one marks the image as decorative
            $img['alt'] = '';
        }
        if ($img['srcset'] === '') {
            $img['srcset'] = null;
            $img['sizes'] = null;
        }

        $imgTag = '<img' . self::attributes($img) . '>';

        $extra = $sources;
        unset($extra['']);
        if (!$picture || $extra === []) {
            return $imgTag;
        }

        $html = '<picture>';
        foreach ($extra as $format => $candidates) {
            $srcset = self::srcset($candidates);
            if ($srcset === '') {
                continue;
            }
            $html .= '<source' . self::attributes([
                'type' => FormatSupport::mimeType((string) $format),
                'srcset' => $srcset,
                'sizes' => $sizes,
            ]) . '>';
        }

        return $html . $imgTag . '</picture>';
    }

    /**
     * @param array<string, scalar|null> $attributes
     */
    public static function attributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }
            if (!preg_match('/^[a-zA-Z_:][a-zA-Z0-9_.:-]*$/', (string) $name)) {
                continue;
            }
            if ($value === true) {
                $html .= ' ' . $name;
                continue;
            }
            $html .= ' ' . $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8') . '"';
        }

        return $html;
    }

    /**
     * Commas and spaces separate srcset candidates, so they are encoded in the URL.
     */
    private static function urlForSrcset(string $uri): string
    {
        return str_replace([' ', ','], ['%20', '%2C'], $uri);
    }

    /**
     * @param array<int, array{uri: string, width: int, height: int}> $candidates
     *
     * @return array<int, array{uri: string, width: int, height: int}>
     */
    private static function sortByWidth(array $candidates): array
    {
        usort($candidates, static function (array $a, array $b): int {
            return (int) $a['width'] <=> (int) $b['width'];
        });

        return $candidates;
    }
}
