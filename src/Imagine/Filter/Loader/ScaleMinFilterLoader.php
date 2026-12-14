<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader;

use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Liip\ImagineBundle\Imagine\Filter\Loader\LoaderInterface;

/**
 * exp/scale_min: scales the image, keeping its proportions, until BOTH sides
 * are at least the target size. The smaller side reaches the target exactly,
 * the other one is equal or larger. This is the "cover" step without a crop.
 *
 *     exp/scale_min: [480, 320]
 *     exp/scale_min: { width: 480, height: 320, upscale: false }
 *
 * upscale (default true): with false an image that already is smaller than
 * the target on either side is left untouched instead of being blown up.
 */
class ScaleMinFilterLoader implements LoaderInterface
{
    public const IDENTIFIER = 'exp/scale_min';

    public function load(ImageInterface $image, array $options = [])
    {
        list($width, $height) = FilterOptions::size($options, self::IDENTIFIER);
        $upscale = FilterOptions::flag($options, 'upscale', true);

        $size = $image->getSize();
        $box = self::coverBox($size->getWidth(), $size->getHeight(), $width, $height, $upscale);
        if ($box === null) {
            return $image;
        }

        return $image->resize(new Box($box[0], $box[1]));
    }

    /**
     * Size that covers the target box, or null when nothing has to change.
     *
     * @return array{0: int, 1: int}|null
     */
    public static function coverBox(int $sourceWidth, int $sourceHeight, int $width, int $height, bool $upscale): ?array
    {
        $ratio = max($width / $sourceWidth, $height / $sourceHeight);
        if ($ratio > 1 && !$upscale) {
            return null;
        }
        if (abs($ratio - 1) < 0.00001) {
            return null;
        }

        // never round below the target on either side
        $newWidth = max($width, (int) round($sourceWidth * $ratio));
        $newHeight = max($height, (int) round($sourceHeight * $ratio));

        return [$newWidth, $newHeight];
    }
}
