<?php
// SPDX-License-Identifier: GPL-2.0-or-later
// This file is part of se7enxweb/exp-image-variations-bundle, licensed under the GNU GPL v2 or any later version.
//
// Plain PHP test runner, no PHPUnit needed:
//
//     php tests/run.php [path/to/vendor/autoload.php]
//
// Without an autoloader only the pure geometry and markup tests run. With
// the autoloader of a project that has imagine/imagine and symfony/config
// (an Exponential Platform install) the image and configuration tests run too.

use Se7enxweb\ExpImageVariationsBundle\DependencyInjection\Configuration;
use Se7enxweb\ExpImageVariationsBundle\DependencyInjection\ExpImageVariationsExtension;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\FocalPointContext;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader\FillFilterLoader;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader\FilterOptions;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader\PadFilterLoader;
use Se7enxweb\ExpImageVariationsBundle\Imagine\Filter\Loader\ScaleMinFilterLoader;
use Se7enxweb\ExpImageVariationsBundle\Render\MarkupBuilder;
use Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSetRegistry;

error_reporting(E_ALL);

$autoload = isset($argv[1]) ? $argv[1] : __DIR__ . '/../vendor/autoload.php';
$haveVendor = is_file($autoload);
if ($haveVendor) {
    require $autoload;
}
spl_autoload_register(static function ($class) {
    $prefix = 'Se7enxweb\\ExpImageVariationsBundle\\';
    if (strpos($class, $prefix) === 0) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

if (!interface_exists('Liip\\ImagineBundle\\Imagine\\Filter\\Loader\\LoaderInterface')) {
    // minimal stand-in so the pure geometry tests run without a vendor tree
    require __DIR__ . '/stubs/LoaderInterface.php';
}

$passed = 0;
$failed = 0;
$skipped = 0;

function check($label, $condition, $detail = '')
{
    global $passed, $failed;
    if ($condition) {
        ++$passed;
        echo "PASS  $label\n";
    } else {
        ++$failed;
        echo "FAIL  $label" . ($detail !== '' ? "  ($detail)" : '') . "\n";
    }
}

function skip($label, $why)
{
    global $skipped;
    ++$skipped;
    echo "SKIP  $label ($why)\n";
}

// ---- options -------------------------------------------------------------
check('size from list', FilterOptions::size([480, 320], 't') === [480, 320]);
check('size from map', FilterOptions::size(['width' => '480', 'height' => 320], 't') === [480, 320]);
$threw = false;
try {
    FilterOptions::size([480], 't');
} catch (\Exception $e) {
    $threw = true;
}
check('size without height is refused', $threw);
check('flag "false" string', FilterOptions::flag(['upscale' => 'false'], 'upscale', true) === false);
check('focus keyword top-left', FilterOptions::focus('top-left') === [0.0, 0.0]);
check('focus percent list', FilterOptions::focus([25, 75]) === [0.25, 0.75]);

// ---- scale_min geometry ----------------------------------------------------
check('scale_min landscape to 480x320', ScaleMinFilterLoader::coverBox(1600, 900, 480, 320, true) === [569, 320]);
check('scale_min portrait to 480x320', ScaleMinFilterLoader::coverBox(900, 1600, 480, 320, true) === [480, 853]);
check('scale_min upscales small image', ScaleMinFilterLoader::coverBox(200, 100, 480, 320, true) === [640, 320]);
check('scale_min no-upscale leaves small image', ScaleMinFilterLoader::coverBox(200, 100, 480, 320, false) === null);

// ---- fill geometry ---------------------------------------------------------
$plan = FillFilterLoader::plan(1600, 900, 480, 320, true, [0.5, 0.5]);
check('fill resizes then crops center', $plan['resize'] === [569, 320] && $plan['crop'] === [45, 0, 480, 320], json_encode($plan));
$plan = FillFilterLoader::plan(1600, 900, 480, 320, true, [0.0, 0.5]);
check('fill focus left starts at 0', $plan['crop'][0] === 0);
$plan = FillFilterLoader::plan(1600, 900, 480, 320, true, [1.0, 0.5]);
check('fill focus right ends at edge', $plan['crop'][0] === 569 - 480);
$plan = FillFilterLoader::plan(300, 300, 480, 320, false, [0.5, 0.5]);
check('fill no-upscale keeps aspect ratio', $plan['resize'] === null && $plan['crop'] === [0, 50, 300, 200], json_encode($plan));

// ---- pad geometry ----------------------------------------------------------
$plan = PadFilterLoader::plan(1600, 900, 480, 480, false, [0.5, 0.5]);
check('pad fits landscape and centers', $plan['resize'] === [480, 270] && $plan['paste'] === [0, 105], json_encode($plan));
$plan = PadFilterLoader::plan(200, 100, 480, 480, false, [0.5, 0.5]);
check('pad keeps small image size', $plan['resize'] === null && $plan['paste'] === [140, 190], json_encode($plan));

// ---- focal point context -------------------------------------------------------
$focal = new FocalPointContext();
$focal->setFromAdditionalData(['focalPointX' => 400, 'focalPointY' => 225], 1600, 900);
check('focal point stored as fractions', $focal->get() === [0.25, 0.25]);
$focal->setFromAdditionalData([], 1600, 900);
check('focal point cleared without data', $focal->get() === null);

// ---- sets ----------------------------------------------------------------
$registry = new VariationSetRegistry([
    'card' => ['variations' => ['card_480', 'card_768', 'card_1200'], 'default' => null, 'sizes' => '100vw', 'formats' => null],
    'logo' => ['variations' => ['logo_240'], 'default' => null, 'sizes' => '240px', 'formats' => []],
], ['avif', 'webp']);
check('default is the middle variation', $registry->get('card')->getDefault() === 'card_768');
check('set inherits global formats', $registry->get('card')->getFormats() === ['avif', 'webp']);
check('set can switch formats off', $registry->get('logo')->getFormats() === []);
check('middle of an odd list', Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSet::middle(['a', 'b', 'c']) === 'b');
check('middle of an even list is the lower one', Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSet::middle(['a', 'b', 'c', 'd']) === 'b');
check('middle ignores keys', Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSet::middle([5 => 'a', 9 => 'b']) === 'a');

// ---- markup ----------------------------------------------------------------
$sources = [
    '' => [
        ['uri' => '/img/a_1200.jpg', 'width' => 1200, 'height' => 800],
        ['uri' => '/img/a 480.jpg', 'width' => 480, 'height' => 320],
        ['uri' => '/img/a_768.jpg', 'width' => 768, 'height' => 512],
    ],
    'webp' => [
        ['uri' => '/img/a_480.jpg.webp', 'width' => 480, 'height' => 320],
    ],
];
check('srcset sorted, encoded, w descriptors', MarkupBuilder::srcset($sources['']) === '/img/a%20480.jpg 480w, /img/a_768.jpg 768w, /img/a_1200.jpg 1200w', MarkupBuilder::srcset($sources['']));
$html = MarkupBuilder::build($sources, $sources[''][2], '50vw', ['alt' => 'A "quoted" <alt>', 'loading' => 'lazy', 'class' => null], true);
check('picture with webp source', strpos($html, '<picture><source type="image/webp" srcset="/img/a_480.jpg.webp 480w" sizes="50vw">') === 0, $html);
check('img carries width and height', strpos($html, 'width="768" height="512"') !== false, $html);
check('alt is escaped', strpos($html, 'alt="A &quot;quoted&quot; &lt;alt&gt;"') !== false, $html);
check('null attribute dropped', strpos($html, 'class=') === false);
$plain = MarkupBuilder::build($sources, $sources[''][2], '50vw', [], false);
check('plain img without picture, empty alt', strpos($plain, '<img src="/img/a_768.jpg"') === 0 && strpos($plain, 'alt=""') !== false, $plain);
check('bad attribute name dropped', MarkupBuilder::attributes(['onclick x' => 'y', 'data-a' => 'b']) === ' data-a="b"');

// ---- configuration and derived variations ----------------------------------------
if ($haveVendor && class_exists('Symfony\\Component\\Config\\Definition\\Processor')) {
    $processor = new Symfony\Component\Config\Definition\Processor();
    $config = $processor->processConfiguration(new Configuration(), [[
        'sets' => [
            'card' => ['card_480', 'card_768'],
            'logo' => ['variations' => ['logo_240'], 'formats' => ['webp']],
            'raw' => ['variations' => ['raw_100'], 'formats' => []],
        ],
    ]]);
    check('short set syntax', $config['sets']['card']['variations'] === ['card_480', 'card_768']);
    $wanted = ExpImageVariationsExtension::formatsPerVariation($config);
    check('formats per variation', $wanted === ['card_480' => ['avif', 'webp'], 'card_768' => ['avif', 'webp'], 'logo_240' => ['webp']], json_encode($wanted));
    $derived = ExpImageVariationsExtension::deriveVariations([
        ['system' => ['default' => ['image_variations' => [
            'card_480' => ['reference' => null, 'filters' => ['exp/fill' => [480, 320]]],
            'other' => ['filters' => []],
        ]]]],
        ['site' => ['system' => ['site' => ['image_variations' => ['logo_240' => ['filters' => ['exp/pad' => [240, 240]]]]]]]],
    ], $wanted);
    check('derived avif twin copies filters', isset($derived['default']['card_480__avif']) && $derived['default']['card_480__avif']['filters'] === ['exp/fill' => [480, 320]], json_encode($derived));
    check('only wanted variations derived', !isset($derived['default']['other__webp']));
    $threw = false;
    try {
        $processor->processConfiguration(new Configuration(), [['sets' => ['x' => ['variations' => ['a'], 'formats' => ['gif']]]]]);
    } catch (\Exception $e) {
        $threw = true;
    }
    check('unknown format refused', $threw);
} else {
    skip('configuration tests', 'symfony/config not available');
}

// ---- real images through Imagine GD ----------------------------------------
if ($haveVendor && class_exists('Imagine\\Gd\\Imagine') && extension_loaded('gd')) {
    $imagine = new Imagine\Gd\Imagine();
    $palette = new Imagine\Image\Palette\RGB();
    $source = $imagine->create(new Imagine\Image\Box(1600, 900), $palette->color('#336699'));

    $out = (new ScaleMinFilterLoader())->load($source->copy(), [480, 320])->getSize();
    check('GD scale_min 1600x900 -> 569x320', [$out->getWidth(), $out->getHeight()] === [569, 320]);

    $fill = new FillFilterLoader($focal);
    foreach ([[480, 320], [768, 512], [1200, 800], [300, 300]] as $target) {
        $out = $fill->load($source->copy(), $target)->getSize();
        check('GD fill exact ' . implode('x', $target), [$out->getWidth(), $out->getHeight()] === $target);
    }
    $small = $imagine->create(new Imagine\Image\Box(200, 100), $palette->color('#000000'));
    $out = $fill->load($small, ['width' => 480, 'height' => 320, 'upscale' => false])->getSize();
    check('GD fill no-upscale stays small at 3:2', [$out->getWidth(), $out->getHeight()] === [150, 100]);

    // a red mark at the left edge survives a crop focused on it
    $marked = $source->copy();
    $marked->paste($imagine->create(new Imagine\Image\Box(80, 80), $palette->color('#ff0000')), new Imagine\Image\Point(60, 410));
    $focal->setFromAdditionalData(['focalPointX' => 100, 'focalPointY' => 450], 1600, 900);
    $cropped = $fill->load($marked, [300, 300]);
    $focal->clear();
    $found = false;
    for ($x = 0; $x < 300 && !$found; ++$x) {
        $color = $cropped->getColorAt(new Imagine\Image\Point($x, 150));
        $found = $color->getValue(Imagine\Image\Palette\Color\ColorInterface::COLOR_RED) > 200
            && $color->getValue(Imagine\Image\Palette\Color\ColorInterface::COLOR_BLUE) < 100;
    }
    check('GD fill honors focal point', $found);

    $pad = new PadFilterLoader($imagine);
    $out = $pad->load($source->copy(), ['width' => 480, 'height' => 480, 'background' => '#f4f4f4']);
    check('GD pad exact 480x480', [$out->getSize()->getWidth(), $out->getSize()->getHeight()] === [480, 480]);
    $corner = $out->getColorAt(new Imagine\Image\Point(0, 0));
    check('GD pad background color', (string) $corner === '#f4f4f4', (string) $corner);
} else {
    skip('image tests', 'imagine/imagine or ext-gd not available');
}

// ---- renderer: the src when the default variation fails ----------------------
if ($haveVendor
    && interface_exists('Ibexa\\Contracts\\Core\\Variation\\VariationHandler')
    && class_exists('Ibexa\\Core\\Repository\\Values\\Content\\Content')
    && class_exists('Ibexa\\Core\\FieldType\\Image\\Value')
    && class_exists('Ibexa\\Contracts\\Core\\Variation\\Values\\ImageVariation')
) {
    // a handler that cannot make the variations named in $failing
    $handler = new class() implements Ibexa\Contracts\Core\Variation\VariationHandler {
        public $failing = [];

        public function getVariation(
            Ibexa\Contracts\Core\Repository\Values\Content\Field $field,
            Ibexa\Contracts\Core\Repository\Values\Content\VersionInfo $versionInfo,
            string $variationName,
            array $parameters = []
        ): Ibexa\Contracts\Core\Variation\Values\Variation {
            if (in_array($variationName, $this->failing, true) || strpos($variationName, '__') !== false) {
                throw new \RuntimeException('cannot make ' . $variationName);
            }
            $width = (int) substr($variationName, strrpos($variationName, '_') + 1);

            return new Ibexa\Contracts\Core\Variation\Values\ImageVariation([
                'uri' => '/var/images/' . $variationName . '.jpg',
                'width' => $width,
                'height' => (int) ($width * 2 / 3),
                'mimeType' => 'image/jpeg',
            ]);
        }
    };
    $content = new Ibexa\Core\Repository\Values\Content\Content([
        'versionInfo' => new Ibexa\Core\Repository\Values\Content\VersionInfo(),
        'prioritizedFieldLanguageCode' => 'eng-GB',
        'internalFields' => [new Ibexa\Contracts\Core\Repository\Values\Content\Field([
            'fieldDefIdentifier' => 'image',
            'languageCode' => 'eng-GB',
            'value' => new Ibexa\Core\FieldType\Image\Value(['id' => 'a/b/photo.jpg', 'alternativeText' => 'Photo', 'width' => 1600, 'height' => 900]),
        ])],
    ]);
    $renderer = new Se7enxweb\ExpImageVariationsBundle\Render\ResponsiveImageRenderer(
        $handler,
        $registry,
        new Se7enxweb\ExpImageVariationsBundle\VariationSet\FormatSupport('liip_imagine.gd'),
        new FocalPointContext()
    );
    $five = new Se7enxweb\ExpImageVariationsBundle\VariationSet\VariationSet('five', ['w_320', 'w_480', 'w_768', 'w_1024', 'w_1600'], 'w_1600', '100vw', []);

    $data = $renderer->collect($content, 'image', $five);
    check('renderer: the set default is the src', $data !== null && $data['default']['name'] === 'w_1600');

    $handler->failing = ['w_1600'];
    $data = $renderer->collect($content, 'image', $five);
    check('renderer: a failed default falls back to the middle generated variation', $data !== null && $data['default']['name'] === 'w_480', $data === null ? 'null' : $data['default']['name']);
    check('renderer: the failed default is left out of srcset', $data !== null && count($data['sources']['']) === 4);

    $handler->failing = ['w_320', 'w_480', 'w_768', 'w_1024', 'w_1600'];
    check('renderer: nothing generated gives no data', $renderer->collect($content, 'image', $five) === null);

    $handler->failing = [];
    $data = $renderer->collect($content, 'image', $registry->get('card'));
    check('renderer: a set without a default uses its middle variation', $data !== null && $data['default']['name'] === 'card_768');
} else {
    skip('renderer tests', 'the platform core is not available');
}

echo "\n$passed passed, $failed failed, $skipped skipped\n";
exit($failed === 0 ? 0 : 1);
