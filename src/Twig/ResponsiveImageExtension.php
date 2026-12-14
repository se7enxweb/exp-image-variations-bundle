<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Twig;

use Se7enxweb\ExpImageVariationsBundle\Render\ResponsiveImageRenderer;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig API:
 *
 *     {{ exp_responsive_image(content, 'image', 'card', { alt: '...', class: 'card__img' }) }}
 *     {{ content|exp_responsive_image('image', 'card') }}
 *     <img src="..." srcset="{{ exp_image_srcset(content, 'image', 'card') }}" ...>
 *     <source type="image/webp" srcset="{{ exp_image_srcset(content, 'image', 'card', 'webp') }}">
 *
 * The markup is returned as Twig\Markup, so it stays safe when it is stored
 * in a variable first ({% set img = exp_responsive_image(...) %}{{ img }}).
 */
class ResponsiveImageExtension extends AbstractExtension
{
    /** @var ResponsiveImageRenderer */
    private $renderer;

    public function __construct(ResponsiveImageRenderer $renderer)
    {
        $this->renderer = $renderer;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('exp_responsive_image', [$this, 'responsiveImage'], ['is_safe' => ['html']]),
            new TwigFunction('exp_image_srcset', [$this->renderer, 'srcset']),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('exp_responsive_image', [$this, 'responsiveImage'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * @param object $content
     * @param array<string, mixed> $options
     */
    public function responsiveImage($content, string $fieldIdentifier, string $setName, array $options = []): Markup
    {
        return new Markup($this->renderer->render($content, $fieldIdentifier, $setName, $options), 'UTF-8');
    }
}
