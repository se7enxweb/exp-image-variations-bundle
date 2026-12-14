<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\VariationSet;

/**
 * The variation sets from exp_image_variations.sets.
 */
class VariationSetRegistry
{
    /** @var array<string, VariationSet> */
    private $sets = [];

    /**
     * @param array<string, array{variations: string[], default: ?string, sizes: string, formats: ?string[]}> $sets
     * @param string[] $globalFormats
     */
    public function __construct(array $sets, array $globalFormats)
    {
        foreach ($sets as $name => $set) {
            $formats = $set['formats'] === null ? $globalFormats : $set['formats'];
            $this->sets[$name] = new VariationSet((string) $name, $set['variations'], $set['default'], $set['sizes'], $formats);
        }
    }

    public function has(string $name): bool
    {
        return isset($this->sets[$name]);
    }

    public function get(string $name): VariationSet
    {
        if (!isset($this->sets[$name])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown image variation set "%s". Configured: %s',
                $name,
                $this->sets === [] ? '(none)' : implode(', ', array_keys($this->sets))
            ));
        }

        return $this->sets[$name];
    }

    /**
     * @return array<string, VariationSet>
     */
    public function all(): array
    {
        return $this->sets;
    }
}
