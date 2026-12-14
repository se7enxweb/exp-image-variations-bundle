<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.

namespace Se7enxweb\ExpImageVariationsBundle\VariationSet;

/**
 * Answers "can the configured image driver write this format?".
 *
 * A <source type="image/avif"> pointing at a file that could not be written
 * would break the image, so unsupported formats are simply left out.
 */
class FormatSupport
{
    private const MIME = [
        'avif' => 'image/avif',
        'webp' => 'image/webp',
    ];

    /** @var string */
    private $driver;

    /** @var array<string, bool> */
    private $cache = [];

    /**
     * @param string $driverService LiipImagine driver service id, e.g. liip_imagine.gd
     */
    public function __construct(string $driverService = 'liip_imagine.gd')
    {
        $driver = strtolower($driverService);
        $dot = strrpos($driver, '.');
        $this->driver = $dot === false ? $driver : (string) substr($driver, $dot + 1);
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    public function isSupported(string $format): bool
    {
        $format = strtolower($format);
        if (!isset($this->cache[$format])) {
            $this->cache[$format] = $this->detect($format);
        }

        return $this->cache[$format];
    }

    /**
     * @param string[] $formats
     *
     * @return string[]
     */
    public function filter(array $formats): array
    {
        return array_values(array_filter($formats, [$this, 'isSupported']));
    }

    public static function mimeType(string $format): string
    {
        $format = strtolower($format);

        return isset(self::MIME[$format]) ? self::MIME[$format] : 'image/' . $format;
    }

    private function detect(string $format): bool
    {
        $infoClass = [
            'gd' => 'Imagine\\Gd\\DriverInfo',
            'imagick' => 'Imagine\\Imagick\\DriverInfo',
            'gmagick' => 'Imagine\\Gmagick\\DriverInfo',
        ];
        if (isset($infoClass[$this->driver]) && class_exists($infoClass[$this->driver])) {
            try {
                $info = call_user_func([$infoClass[$this->driver], 'get'], false);
                if ($info !== null && method_exists($info, 'isFormatSupported')) {
                    return (bool) $info->isFormatSupported($format);
                }
            } catch (\Throwable $e) {
                return false;
            }
        }

        // older Imagine releases: ask the extension directly
        if ($this->driver === 'gd') {
            return function_exists('image' . $format);
        }
        if ($this->driver === 'imagick' && class_exists('Imagick')) {
            return count(\Imagick::queryFormats(strtoupper($format))) > 0;
        }

        return false;
    }
}
