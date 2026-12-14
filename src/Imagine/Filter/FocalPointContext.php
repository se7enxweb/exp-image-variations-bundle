<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Imagine\Filter;

/**
 * Carries the focal point of the image that is being processed right now.
 *
 * A LiipImagine filter only sees pixels, not the content field. The renderer
 * and the warm command set the point of the field they are about to generate
 * variations for, and exp/fill reads it. The point is stored as fractions of
 * the original image (0..1), so it stays correct whatever the reference
 * variation scaled the image to.
 *
 * The image field stores the point in additionalData as focalPointX and
 * focalPointY, in pixels of the original image.
 */
class FocalPointContext
{
    /** @var array{0: float, 1: float}|null */
    private $point;

    public function set(?float $x, ?float $y): void
    {
        $this->point = ($x === null || $y === null) ? null : [max(0.0, min(1.0, $x)), max(0.0, min(1.0, $y))];
    }

    /**
     * @param array<string, mixed> $additionalData field value additionalData
     */
    public function setFromAdditionalData(array $additionalData, ?int $width, ?int $height): void
    {
        if (
            !isset($additionalData['focalPointX'], $additionalData['focalPointY'])
            || !is_numeric($additionalData['focalPointX']) || !is_numeric($additionalData['focalPointY'])
            || empty($width) || empty($height)
        ) {
            $this->point = null;

            return;
        }

        $this->set((float) $additionalData['focalPointX'] / $width, (float) $additionalData['focalPointY'] / $height);
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    public function get(): ?array
    {
        return $this->point;
    }

    public function clear(): void
    {
        $this->point = null;
    }
}
