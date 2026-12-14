<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// Test stand-in for liip/imagine-bundle's filter loader interface, loaded only when the real one is missing.

namespace Liip\ImagineBundle\Imagine\Filter\Loader;

use Imagine\Image\ImageInterface;

interface LoaderInterface
{
    public function load(ImageInterface $image, array $options = []);
}
