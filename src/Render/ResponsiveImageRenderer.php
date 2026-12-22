<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\Render;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Contracts\Core\Variation\VariationHandler;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Se7enxweb\ExpImageVariationsBundle\DependencyInjection\ExpImageVariationsExtension;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\FocalPointContext;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\FormatSupport;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSet;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSetRegistry;

/**
 * Renders an image field, or an Image Asset field, with a variation set.
 *
 * It asks the platform's variation handler for every variation of the set
 * (and its WebP/AVIF twins), so files are generated on first use and stored
 * like any other image variation; the markup carries their real sizes.
 */
class ResponsiveImageRenderer
{
    private const IMAGE_VALUE = 'Ibexa\\Core\\FieldType\\Image\\Value';
    private const ASSET_VALUE = 'Ibexa\\Core\\FieldType\\ImageAsset\\Value';

    /** @var VariationHandler */
    private $variationHandler;

    /** @var VariationSetRegistry */
    private $sets;

    /** @var FormatSupport */
    private $formatSupport;

    /** @var FocalPointContext */
    private $focalPoint;

    /** @var ContentService|null */
    private $contentService;

    /** @var object|null Ibexa\Core\FieldType\ImageAsset\AssetMapper */
    private $assetMapper;

    /** @var string */
    private $loading;

    /** @var string */
    private $decoding;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        VariationHandler $variationHandler,
        VariationSetRegistry $sets,
        FormatSupport $formatSupport,
        FocalPointContext $focalPoint,
        ?ContentService $contentService = null,
        $assetMapper = null,
        string $loading = 'lazy',
        string $decoding = 'async',
        ?LoggerInterface $logger = null
    ) {
        $this->variationHandler = $variationHandler;
        $this->sets = $sets;
        $this->formatSupport = $formatSupport;
        $this->focalPoint = $focalPoint;
        $this->contentService = $contentService;
        $this->assetMapper = $assetMapper;
        $this->loading = $loading;
        $this->decoding = $decoding;
        $this->logger = $logger !== null ? $logger : new NullLogger();
    }

    /**
     * Options: alt, class, sizes, loading, decoding, fetchpriority, id,
     * picture (true/false; default: true when an extra format is available),
     * formats (override the set's list, [] for none), attr (extra attributes).
     *
     * @param object $content API content or Site API content (innerContent)
     * @param array<string, mixed> $options
     */
    public function render($content, string $fieldIdentifier, string $setName, array $options = []): string
    {
        $set = $this->sets->get($setName);
        $data = $this->collect($content, $fieldIdentifier, $set, isset($options['formats']) && is_array($options['formats']) ? $options['formats'] : null);
        if ($data === null) {
            return '';
        }

        $attributes = [
            'alt' => array_key_exists('alt', $options) ? $options['alt'] : $data['alt'],
            'class' => isset($options['class']) ? $options['class'] : null,
            'id' => isset($options['id']) ? $options['id'] : null,
            'loading' => isset($options['loading']) ? $options['loading'] : $this->loading,
            'decoding' => isset($options['decoding']) ? $options['decoding'] : $this->decoding,
            'fetchpriority' => isset($options['fetchpriority']) ? $options['fetchpriority'] : null,
        ];
        if (isset($options['attr']) && is_array($options['attr'])) {
            foreach ($options['attr'] as $name => $value) {
                $attributes[(string) $name] = $value;
            }
        }
        if ($attributes['loading'] === 'auto') {
            $attributes['loading'] = null;
        }

        $picture = array_key_exists('picture', $options) ? (bool) $options['picture'] : true;

        return MarkupBuilder::build(
            $data['sources'],
            $data['default'],
            isset($options['sizes']) ? (string) $options['sizes'] : $set->getSizes(),
            $attributes,
            $picture
        );
    }

    /**
     * Only the srcset value, for hand-written markup.
     *
     * @param object $content
     */
    public function srcset($content, string $fieldIdentifier, string $setName, ?string $format = null): string
    {
        $set = $this->sets->get($setName);
        $data = $this->collect($content, $fieldIdentifier, $set, $format === null ? [] : [$format]);
        $key = $format === null ? '' : strtolower($format);
        if ($data === null || !isset($data['sources'][$key])) {
            return '';
        }

        return MarkupBuilder::srcset($data['sources'][$key]);
    }

    /**
     * Generates (when missing) and returns every variation of the set.
     *
     * @param object $content
     * @param string[]|null $formats null = the set's formats
     *
     * @return array{sources: array<string, array<int, array{uri: string, width: int, height: int, name: string, mime: string}>>, default: array{uri: string, width: int, height: int}, alt: string}|null
     */
    public function collect($content, string $fieldIdentifier, VariationSet $set, ?array $formats = null): ?array
    {
        $resolved = $this->resolveField($this->unwrap($content), $fieldIdentifier);
        if ($resolved === null) {
            return null;
        }
        list($field, $versionInfo, $alt) = $resolved;

        $formats = $this->formatSupport->filter($formats === null ? $set->getFormats() : $formats);
        $sources = ['' => []];
        $default = null;

        $value = $field->value;
        $this->focalPoint->setFromAdditionalData(
            isset($value->additionalData) && is_array($value->additionalData) ? $value->additionalData : [],
            isset($value->width) ? (int) $value->width : null,
            isset($value->height) ? (int) $value->height : null
        );

        try {
            foreach ($set->getVariations() as $name) {
                $candidate = $this->variation($field, $versionInfo, $name);
                if ($candidate === null) {
                    continue;
                }
                $sources[''][] = $candidate;
                if ($name === $set->getDefault()) {
                    $default = $candidate;
                }
                foreach ($formats as $format) {
                    $twin = $this->variation($field, $versionInfo, ExpImageVariationsExtension::derivedName($name, $format));
                    if ($twin !== null) {
                        $sources[$format][] = $twin;
                    }
                }
            }
        } finally {
            $this->focalPoint->clear();
        }

        if ($sources[''] === []) {
            return null;
        }
        if ($default === null) {
            // the default variation failed: use the middle of the ones generated, as a set
            // without a default does, rather than the smallest
            $default = VariationSet::middle($sources['']);
        }

        return ['sources' => $sources, 'default' => $default, 'alt' => $alt];
    }

    /**
     * @return array{0: Field, 1: VersionInfo, 2: string}|null
     */
    public function resolveField(Content $content, string $fieldIdentifier): ?array
    {
        $field = $content->getField($fieldIdentifier);
        if ($field === null || $field->value === null) {
            return null;
        }

        $valueClass = self::ASSET_VALUE;
        if ($field->value instanceof $valueClass) {
            return $this->resolveAsset($field);
        }

        $valueClass = self::IMAGE_VALUE;
        if (!$field->value instanceof $valueClass || empty($field->value->id)) {
            return null;
        }

        return [$field, $content->getVersionInfo(), (string) $field->value->alternativeText];
    }

    /**
     * @param object $content
     */
    public function unwrap($content): Content
    {
        if ($content instanceof Content) {
            return $content;
        }
        // Site API content keeps the repository content in innerContent
        if (is_object($content)) {
            try {
                $inner = $content->innerContent;
                if ($inner instanceof Content) {
                    return $inner;
                }
            } catch (\Throwable $e) {
                // fall through to the error below
            }
        }

        throw new \InvalidArgumentException('exp_responsive_image expects a content object');
    }

    /**
     * @return array{0: Field, 1: VersionInfo, 2: string}|null
     */
    private function resolveAsset(Field $assetField): ?array
    {
        $assetValue = $assetField->value;
        if (empty($assetValue->destinationContentId) || $this->contentService === null || $this->assetMapper === null) {
            return null;
        }

        try {
            $asset = $this->contentService->loadContent((int) $assetValue->destinationContentId);
            $field = $this->assetMapper->getAssetField($asset);
        } catch (\Exception $e) {
            $this->logger->warning('exp_image_variations: image asset {id} not loaded: {message}', [
                'id' => $assetValue->destinationContentId,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        // the alternative text set on the relation wins over the asset's own
        $alt = !empty($assetValue->alternativeText) ? (string) $assetValue->alternativeText : (string) $field->value->alternativeText;

        return [$field, $asset->getVersionInfo(), $alt];
    }

    /**
     * @return array{uri: string, width: int, height: int, name: string, mime: string}|null
     */
    private function variation(Field $field, VersionInfo $versionInfo, string $name): ?array
    {
        try {
            $variation = $this->variationHandler->getVariation($field, $versionInfo, $name);
        } catch (\Exception $e) {
            $this->logger->warning('exp_image_variations: variation {name} failed: {message}', [
                'name' => $name,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        return [
            'uri' => (string) $variation->uri,
            'width' => isset($variation->width) ? (int) $variation->width : 0,
            'height' => isset($variation->height) ? (int) $variation->height : 0,
            'name' => $name,
            'mime' => isset($variation->mimeType) ? (string) $variation->mimeType : '',
        ];
    }
}
