<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\VariationSet;

/**
 * A named group of image variations that show the same picture at
 * different widths, e.g. card: [card_480, card_768, card_1200].
 */
final class VariationSet
{
    /** @var string */
    private $name;

    /** @var string[] */
    private $variations;

    /** @var string */
    private $default;

    /** @var string */
    private $sizes;

    /** @var string[] */
    private $formats;

    /**
     * @param string[] $variations
     * @param string[] $formats
     */
    public function __construct(string $name, array $variations, ?string $default, string $sizes, array $formats)
    {
        if ($variations === []) {
            throw new \InvalidArgumentException(sprintf('Variation set "%s" has no variations', $name));
        }
        if ($default !== null && !in_array($default, $variations, true)) {
            throw new \InvalidArgumentException(sprintf('Variation set "%s": default "%s" is not one of its variations', $name, $default));
        }

        $this->name = $name;
        $this->variations = array_values($variations);
        // without a default the middle variation is a fair src for old browsers
        $this->default = $default !== null ? $default : self::middle($this->variations);
        $this->sizes = $sizes;
        $this->formats = array_values($formats);
    }

    /**
     * The middle item of a list (the lower one of the two middle items for an even count).
     *
     * A set without a default uses its middle variation for the src of the <img>, and the
     * renderer uses the middle of the variations it could generate when the default failed.
     *
     * @template T
     *
     * @param array<int|string, T> $items not empty
     *
     * @return T
     */
    public static function middle(array $items)
    {
        if ($items === []) {
            throw new \InvalidArgumentException('The middle of an empty list is undefined');
        }
        $items = array_values($items);

        return $items[(int) floor((count($items) - 1) / 2)];
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return string[]
     */
    public function getVariations(): array
    {
        return $this->variations;
    }

    public function getDefault(): string
    {
        return $this->default;
    }

    public function getSizes(): string
    {
        return $this->sizes;
    }

    /**
     * Extra formats as configured (not yet filtered by driver support).
     *
     * @return string[]
     */
    public function getFormats(): array
    {
        return $this->formats;
    }
}
