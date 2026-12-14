<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader;

/**
 * Reads the options of the exact-size filters.
 *
 * Both spellings are accepted in image_variations:
 *
 *     exp/fill: [480, 320]
 *     exp/fill: { width: 480, height: 320, upscale: false, focus: [50, 30] }
 */
final class FilterOptions
{
    /**
     * @param array<int|string, mixed> $options
     *
     * @return array{0: int, 1: int}
     */
    public static function size(array $options, string $filter): array
    {
        $width = isset($options['width']) ? $options['width'] : (isset($options[0]) ? $options[0] : null);
        $height = isset($options['height']) ? $options['height'] : (isset($options[1]) ? $options[1] : null);

        if (!is_numeric($width) || !is_numeric($height) || (int) $width < 1 || (int) $height < 1) {
            throw new \InvalidArgumentException(sprintf('Filter "%s" needs a positive width and height, e.g. [480, 320]', $filter));
        }

        return [(int) $width, (int) $height];
    }

    /**
     * @param array<int|string, mixed> $options
     */
    public static function flag(array $options, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $options)) {
            return $default;
        }
        $value = $options[$key];
        if (is_string($value)) {
            return !in_array(strtolower($value), ['0', 'false', 'no', 'off', ''], true);
        }

        return (bool) $value;
    }

    /**
     * Focus point as fractions (0..1) of the image, from "center", "top",
     * "bottom-left" ... or [x%, y%].
     *
     * @param mixed $focus
     *
     * @return array{0: float, 1: float}
     */
    public static function focus($focus): array
    {
        if (is_array($focus) && count($focus) >= 2) {
            $values = array_values($focus);

            return [self::clamp((float) $values[0] / 100), self::clamp((float) $values[1] / 100)];
        }

        $x = 0.5;
        $y = 0.5;
        foreach (explode('-', strtolower(trim((string) $focus))) as $word) {
            if ($word === 'left') {
                $x = 0.0;
            } elseif ($word === 'right') {
                $x = 1.0;
            } elseif ($word === 'top') {
                $y = 0.0;
            } elseif ($word === 'bottom') {
                $y = 1.0;
            }
        }

        return [$x, $y];
    }

    public static function clamp(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
