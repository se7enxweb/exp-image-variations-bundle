<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle;

use Se7enxweb\ExpImageVariationsBundle\DependencyInjection\ExpImageVariationsExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Responsive, exact-size image variations for Exponential Platform.
 */
class ExpImageVariationsBundle extends Bundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        return new ExpImageVariationsExtension();
    }
}
