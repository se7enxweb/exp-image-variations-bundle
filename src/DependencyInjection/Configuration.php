<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Semantic configuration of the "exp_image_variations" key.
 *
 *     exp_image_variations:
 *         formats: [avif, webp]            # extra source formats, most preferred first
 *         format_quality: { avif: 60, webp: 80 }
 *         loading: lazy                    # default for the img loading attribute
 *         decoding: async                  # default for the img decoding attribute
 *         sets:
 *             card:
 *                 variations: [card_480, card_768, card_1200]
 *                 default: card_768        # used for src, width and height
 *                 sizes: '(min-width: 64em) 33vw, (min-width: 48em) 50vw, 100vw'
 *                 formats: ~               # null = the global list, [] = none for this set
 */
class Configuration implements ConfigurationInterface
{
    public const ALIAS = 'exp_image_variations';

    public const KNOWN_FORMATS = ['avif', 'webp'];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ALIAS);
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->arrayNode('formats')
                    ->info('Extra formats offered as <source> elements, most preferred first. Formats the image driver cannot write are skipped at render time.')
                    ->defaultValue(['avif', 'webp'])
                    ->enumPrototype()->values(self::KNOWN_FORMATS)->end()
                ->end()
                ->arrayNode('format_quality')
                    ->info('Encoder quality per extra format (1-100).')
                    ->useAttributeAsKey('format')
                    ->defaultValue(['avif' => 60, 'webp' => 80])
                    ->integerPrototype()->min(1)->max(100)->end()
                ->end()
                ->enumNode('loading')
                    ->values(['lazy', 'eager', 'auto'])
                    ->defaultValue('lazy')
                ->end()
                ->enumNode('decoding')
                    ->values(['async', 'sync', 'auto'])
                    ->defaultValue('async')
                ->end()
                ->arrayNode('sets')
                    ->info('Named variation sets. Each variation must exist in ibexa.system.<scope>.image_variations.')
                    ->useAttributeAsKey('name')
                    ->normalizeKeys(false)
                    ->arrayPrototype()
                        ->beforeNormalization()
                            ->ifTrue(static function ($v) { return is_array($v) && isset($v[0]); })
                            ->then(static function ($v) { return ['variations' => $v]; })
                        ->end()
                        ->children()
                            ->arrayNode('variations')
                                ->isRequired()
                                ->requiresAtLeastOneElement()
                                ->scalarPrototype()->cannotBeEmpty()->end()
                            ->end()
                            ->scalarNode('default')->defaultNull()->end()
                            ->scalarNode('sizes')->defaultValue('100vw')->end()
                            ->variableNode('formats')
                                ->info('null = the global list, [] = no extra formats for this set')
                                ->defaultNull()
                                ->validate()
                                    ->ifTrue(static function ($v) {
                                        if ($v === null) {
                                            return false;
                                        }
                                        if (!is_array($v)) {
                                            return true;
                                        }
                                        foreach ($v as $format) {
                                            if (!in_array($format, Configuration::KNOWN_FORMATS, true)) {
                                                return true;
                                            }
                                        }

                                        return false;
                                    })
                                    ->thenInvalid('formats must be null or a list of: ' . implode(', ', self::KNOWN_FORMATS) . '; got %s')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
