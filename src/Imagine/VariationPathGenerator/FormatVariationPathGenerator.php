<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Imagine\VariationPathGenerator;

use Ibexa\Contracts\Core\Variation\VariationPathGenerator;
use Liip\ImagineBundle\Imagine\Filter\FilterConfiguration;

/**
 * Gives a variation written in another format a file name with the right
 * extension. The platform does this for WebP; this decorator does it for
 * AVIF (and any other format a filter set names), so the web server sends
 * the right Content-Type and the file cannot be mistaken for the original.
 */
class FormatVariationPathGenerator implements VariationPathGenerator
{
    /** Formats the platform already handles itself. */
    private const HANDLED_UPSTREAM = ['webp'];

    /** @var VariationPathGenerator */
    private $inner;

    /** @var FilterConfiguration */
    private $filterConfiguration;

    public function __construct(VariationPathGenerator $inner, FilterConfiguration $filterConfiguration)
    {
        $this->inner = $inner;
        $this->filterConfiguration = $filterConfiguration;
    }

    public function getVariationPath(string $path, string $variation): string
    {
        $variationPath = $this->inner->getVariationPath($path, $variation);

        try {
            $config = $this->filterConfiguration->get($variation);
        } catch (\Exception $e) {
            return $variationPath;
        }

        $format = isset($config['format']) ? strtolower((string) $config['format']) : '';
        if ($format === '' || in_array($format, self::HANDLED_UPSTREAM, true)) {
            return $variationPath;
        }
        if (strtolower(pathinfo($variationPath, PATHINFO_EXTENSION)) === $format) {
            return $variationPath;
        }

        return $variationPath . '.' . $format;
    }
}
