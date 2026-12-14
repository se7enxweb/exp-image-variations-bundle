<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader;

use Imagine\Exception\InvalidArgumentException;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\ImagineInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Liip\ImagineBundle\Imagine\Filter\Loader\LoaderInterface;

/**
 * exp/pad: exactly width x height without cutting anything. The whole image
 * is fitted inside the box and the rest is filled with a background color.
 * Logos and product shots on a fixed grid are the usual case.
 *
 *     exp/pad: [480, 480]
 *     exp/pad: { width: 480, height: 480, background: '#f4f4f4', alpha: 0, upscale: false, position: center }
 *
 * background: hex color, default #ffffff.
 * alpha: 0 (opaque) to 100 (fully transparent); only kept by PNG, WebP, AVIF.
 * upscale (default false): with true a small image is enlarged to touch the box.
 * position: where the image sits, as for exp/fill focus (default center).
 */
class PadFilterLoader implements LoaderInterface
{
    public const IDENTIFIER = 'exp/pad';

    /** @var ImagineInterface */
    private $imagine;

    public function __construct(ImagineInterface $imagine)
    {
        $this->imagine = $imagine;
    }

    public function load(ImageInterface $image, array $options = [])
    {
        list($width, $height) = FilterOptions::size($options, self::IDENTIFIER);
        $upscale = FilterOptions::flag($options, 'upscale', false);
        $background = isset($options['background']) ? (string) $options['background'] : '#ffffff';
        $alpha = isset($options['alpha']) ? (int) $options['alpha'] : 0;
        if (!preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $background)) {
            throw new InvalidArgumentException(sprintf('Filter "%s": background must be a hex color, got "%s"', self::IDENTIFIER, $background));
        }
        $position = FilterOptions::focus(isset($options['position']) ? $options['position'] : 'center');

        $size = $image->getSize();
        $plan = self::plan($size->getWidth(), $size->getHeight(), $width, $height, $upscale, $position);

        if ($plan['resize'] !== null) {
            $image = $image->resize(new Box($plan['resize'][0], $plan['resize'][1]));
        }

        $palette = new RGB();
        $canvas = $this->imagine->create(
            new Box($width, $height),
            $palette->color($background, max(0, min(100, 100 - $alpha)))
        );

        return $canvas->paste($image, new Point($plan['paste'][0], $plan['paste'][1]));
    }

    /**
     * @param array{0: float, 1: float} $position fractions 0..1
     *
     * @return array{resize: array{0: int, 1: int}|null, paste: array{0: int, 1: int}}
     */
    public static function plan(int $sourceWidth, int $sourceHeight, int $width, int $height, bool $upscale, array $position): array
    {
        $ratio = min($width / $sourceWidth, $height / $sourceHeight);
        if ($ratio > 1 && !$upscale) {
            $ratio = 1.0;
        }

        $resize = null;
        $newWidth = $sourceWidth;
        $newHeight = $sourceHeight;
        if (abs($ratio - 1) >= 0.00001) {
            $newWidth = max(1, min($width, (int) round($sourceWidth * $ratio)));
            $newHeight = max(1, min($height, (int) round($sourceHeight * $ratio)));
            $resize = [$newWidth, $newHeight];
        }

        return [
            'resize' => $resize,
            'paste' => [
                (int) round(($width - $newWidth) * $position[0]),
                (int) round(($height - $newHeight) * $position[1]),
            ],
        ];
    }
}
