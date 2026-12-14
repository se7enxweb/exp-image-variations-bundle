<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Loads the services and, before the platform configuration is processed,
 * derives one extra image variation per variation and extra format.
 *
 * For a set "card" with the variation "card_480" and the formats [avif, webp]
 * the extension prepends, in every scope that defines card_480:
 *
 *     ibexa.system.<scope>.image_variations.card_480__avif  (same reference and filters)
 *     ibexa.system.<scope>.image_variations.card_480__webp
 *     liip_imagine.filter_sets.card_480__avif: { format: avif, quality: 60 }
 *     liip_imagine.filter_sets.card_480__webp: { format: webp, quality: 80 }
 *
 * The platform merges the LiipImagine filter set into the variation of the
 * same name, so the derived variation is the original one written in a
 * different format. A variation defined by hand under the derived name wins.
 */
class ExpImageVariationsExtension extends Extension implements PrependExtensionInterface
{
    public const FORMAT_SEPARATOR = '__';

    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $container->setParameter('exp_image_variations.sets', $config['sets']);
        $container->setParameter('exp_image_variations.formats', $config['formats']);
        $container->setParameter('exp_image_variations.format_quality', $config['format_quality']);
        $container->setParameter('exp_image_variations.loading', $config['loading']);
        $container->setParameter('exp_image_variations.decoding', $config['decoding']);
    }

    public function prepend(ContainerBuilder $container): void
    {
        $config = (new Processor())->processConfiguration(
            new Configuration(),
            $container->getExtensionConfig(Configuration::ALIAS)
        );

        $wanted = self::formatsPerVariation($config);
        if ($wanted === [] || !$container->hasExtension('ibexa')) {
            return;
        }

        $derived = self::deriveVariations($container->getExtensionConfig('ibexa'), $wanted);
        if ($derived === []) {
            return;
        }

        $filterSets = [];
        foreach ($derived as $scope => $variations) {
            $container->prependExtensionConfig('ibexa', [
                'system' => [$scope => ['image_variations' => $variations]],
            ]);
            foreach (array_keys($variations) as $name) {
                $format = substr($name, strrpos($name, self::FORMAT_SEPARATOR) + strlen(self::FORMAT_SEPARATOR));
                $filterSets[$name] = [
                    'format' => $format,
                    'quality' => (int) ($config['format_quality'][$format] ?? 80),
                ];
            }
        }

        if ($container->hasExtension('liip_imagine')) {
            $container->prependExtensionConfig('liip_imagine', ['filter_sets' => $filterSets]);
        }
    }

    /**
     * Variation name => list of extra formats it needs.
     *
     * @param array<string, mixed> $config processed bundle configuration
     *
     * @return array<string, string[]>
     */
    public static function formatsPerVariation(array $config): array
    {
        $result = [];
        foreach ($config['sets'] as $set) {
            $formats = $set['formats'] === null ? $config['formats'] : $set['formats'];
            foreach ($set['variations'] as $variation) {
                $current = isset($result[$variation]) ? $result[$variation] : [];
                $result[$variation] = array_values(array_unique(array_merge($current, $formats)));
            }
        }

        return array_filter($result);
    }

    /**
     * Builds scope => [derived name => definition] from the raw platform configs.
     *
     * @param array<int, array<string, mixed>> $ibexaConfigs
     * @param array<string, string[]> $wanted
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function deriveVariations(array $ibexaConfigs, array $wanted): array
    {
        $definitions = [];
        foreach ($ibexaConfigs as $ibexaConfig) {
            if (!isset($ibexaConfig['system']) || !is_array($ibexaConfig['system'])) {
                continue;
            }
            foreach ($ibexaConfig['system'] as $scope => $scopeConfig) {
                if (!isset($scopeConfig['image_variations']) || !is_array($scopeConfig['image_variations'])) {
                    continue;
                }
                foreach ($scopeConfig['image_variations'] as $name => $definition) {
                    if (isset($wanted[$name]) && is_array($definition)) {
                        // later configs win, as in the platform's own merge
                        $definitions[$scope][$name] = $definition;
                    }
                }
            }
        }

        $derived = [];
        foreach ($definitions as $scope => $variations) {
            foreach ($variations as $name => $definition) {
                foreach ($wanted[$name] as $format) {
                    $copy = [];
                    if (array_key_exists('reference', $definition)) {
                        $copy['reference'] = $definition['reference'];
                    }
                    if (isset($definition['filters'])) {
                        $copy['filters'] = $definition['filters'];
                    }
                    if (isset($definition['post_processors'])) {
                        $copy['post_processors'] = $definition['post_processors'];
                    }
                    $derived[$scope][self::derivedName($name, $format)] = $copy;
                }
            }
        }

        return $derived;
    }

    public static function derivedName(string $variation, string $format): string
    {
        return $variation . self::FORMAT_SEPARATOR . $format;
    }
}
