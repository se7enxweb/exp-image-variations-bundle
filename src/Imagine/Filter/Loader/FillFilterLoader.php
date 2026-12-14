<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader;

use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\Point;
use Liip\ImagineBundle\Imagine\Filter\Loader\LoaderInterface;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\FocalPointContext;

/**
 * exp/fill: exactly width x height. Covers the box (scale_min), then crops
 * the overflow around a focus point.
 *
 *     exp/fill: [480, 320]
 *     exp/fill: { width: 480, height: 320, focus: top, use_focal_point: true, upscale: true }
 *
 * focus: "center" (default), "top", "bottom", "left", "right", "top-left" ...
 *        or [x%, y%] of the image.
 * use_focal_point (default true): a focal point stored on the image field
 *        (additionalData focalPointX/focalPointY) wins over "focus" when the
 *        variation is generated through the bundle's renderer or warm command.
 * upscale (default true): with false a small image is not enlarged; it is
 *        cropped to the target aspect ratio at its own size instead.
 */
class FillFilterLoader implements LoaderInterface
{
    public const IDENTIFIER = 'exp/fill';

    /** @var FocalPointContext|null */
    private $focalPointContext;

    public function __construct(?FocalPointContext $focalPointContext = null)
    {
        $this->focalPointContext = $focalPointContext;
    }

    public function load(ImageInterface $image, array $options = [])
    {
        list($width, $height) = FilterOptions::size($options, self::IDENTIFIER);
        $upscale = FilterOptions::flag($options, 'upscale', true);

        $focus = FilterOptions::focus(isset($options['focus']) ? $options['focus'] : 'center');
        if (FilterOptions::flag($options, 'use_focal_point', true) && $this->focalPointContext !== null) {
            $point = $this->focalPointContext->get();
            if ($point !== null) {
                $focus = $point;
            }
        }

        $size = $image->getSize();
        $plan = self::plan($size->getWidth(), $size->getHeight(), $width, $height, $upscale, $focus);

        if ($plan['resize'] !== null) {
            $image = $image->resize(new Box($plan['resize'][0], $plan['resize'][1]));
        }
        if ($plan['crop'] !== null) {
            $image = $image->crop(new Point($plan['crop'][0], $plan['crop'][1]), new Box($plan['crop'][2], $plan['crop'][3]));
        }

        return $image;
    }

    /**
     * Pure geometry, kept separate so it can be tested without an image.
     *
     * @param array{0: float, 1: float} $focus fractions 0..1
     *
     * @return array{resize: array{0: int, 1: int}|null, crop: array{0: int, 1: int, 2: int, 3: int}|null}
     */
    public static function plan(int $sourceWidth, int $sourceHeight, int $width, int $height, bool $upscale, array $focus): array
    {
        $resize = ScaleMinFilterLoader::coverBox($sourceWidth, $sourceHeight, $width, $height, $upscale);
        $currentWidth = $resize === null ? $sourceWidth : $resize[0];
        $currentHeight = $resize === null ? $sourceHeight : $resize[1];

        $cropWidth = $width;
        $cropHeight = $height;
        if ($currentWidth < $width || $currentHeight < $height) {
            // not upscaled: largest box of the target aspect ratio that fits
            $ratio = min($currentWidth / $width, $currentHeight / $height);
            $cropWidth = max(1, (int) floor($width * $ratio));
            $cropHeight = max(1, (int) floor($height * $ratio));
        }

        if ($cropWidth === $currentWidth && $cropHeight === $currentHeight) {
            return ['resize' => $resize, 'crop' => null];
        }

        $x = self::offset($currentWidth, $cropWidth, $focus[0]);
        $y = self::offset($currentHeight, $cropHeight, $focus[1]);

        return ['resize' => $resize, 'crop' => [$x, $y, $cropWidth, $cropHeight]];
    }

    /**
     * Places the window so the focus is as central as the edges allow.
     */
    private static function offset(int $available, int $window, float $focus): int
    {
        $offset = (int) round($focus * $available - $window / 2);

        return max(0, min($available - $window, $offset));
    }
}
