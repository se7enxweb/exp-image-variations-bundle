# Exponential Image Variations Bundle (exp-image-variations-bundle)

Responsive images for Exponential Platform with image variations that come out at **exactly** the size the
design asks for, and markup that lets the browser pick the right file.

- Three image filters for `image_variations`: `exp/fill` (cover and crop around a focal point, exact size),
  `exp/scale_min` (the shorter side reaches the target, no crop) and `exp/pad` (fit inside, fill the rest
  with a background color, exact size).
- **Variation sets**: name a group such as `card: [card_480, card_768, card_1200]` once and render it with one
  Twig call as `<img srcset sizes width height loading decoding>` or as `<picture>` with AVIF and WebP sources.
  The AVIF and WebP twins of every variation are derived automatically; formats the image driver cannot write
  are left out.
- Works for **image fields** and **Image Asset fields** (the asset's image is resolved for you).
- Console commands: `exp:image-variations:sets` lists every set with its filters and format support,
  `exp:image-variations:warm <contentId>...` generates all variations ahead of the first visitor and prints
  the real size of every file.

The same filters for the legacy kernel (`image.ini`) are in the sibling extension
[se7enxweb/exp_image_filters](https://github.com/se7enxweb/exp_image_filters).

## What the platform already does

Use the built-in tools first; many pages need nothing more.

- **Image variations** are defined per siteaccess scope under `ibexa.system.<scope>.image_variations`. Each has a
  `reference` (the variation it starts from, default the original) and a list of `filters`.
- **Filters available out of the box**: `geometry/scaledownonly`, `geometry/scalewidthdownonly`,
  `geometry/scaleheightdownonly`, `geometry/scalewidth`, `geometry/scaleheight`, `geometry/scale` (fit inside a
  box), `geometry/scaleexact` (exact size, **distorted** when the ratios differ), `geometry/scalepercent`,
  `geometry/crop` (a fixed window), `border`, `filter/noise`, `filter/swirl`, `colorspace/gray`, plus every
  LiipImagine filter (`thumbnail`, `relative_resize`, `crop`, `resize`, `strip`, ...).
- **WebP**: a LiipImagine filter set with the same name as a variation and `format: webp` makes that variation a
  WebP file with a `.webp` suffix.
- **Twig**: `ibexa_image_alias(field, versionInfo, 'name')` returns the variation (`uri`, `width`, `height`),
  `ibexa_render_field(content, 'image', {parameters: {alias: 'name'}})` renders one `<img>`.

What is missing: a cover scale (`geometry/scale` fits *inside*, so one side ends up short), an exact size without
distortion or a fixed crop window, padding, a way to keep a focal point in view, AVIF file names, and anything that
turns several variations into `srcset`/`sizes`/`<picture>` markup with the real width and height of each file.

## Install

```bash
composer require se7enxweb/exp-image-variations-bundle
```

Register the bundle (Symfony Flex does this for you):

```php
// config/bundles.php
Se7enxweb\ExpImageVariationsBundle\ExpImageVariationsBundle::class => ['all' => true],
```

Then define variations and sets, e.g. in `config/packages/exp_image_variations.yaml`:

```yaml
ibexa:
    system:
        site_group:
            image_variations:
                card_480:  { reference: ~, filters: { exp/fill: { width: 480,  height: 320 } } }
                card_768:  { reference: ~, filters: { exp/fill: { width: 768,  height: 512 } } }
                card_1200: { reference: ~, filters: { exp/fill: { width: 1200, height: 800 } } }

exp_image_variations:
    formats: [avif, webp]          # extra <source> formats, most preferred first
    format_quality: { avif: 60, webp: 80 }
    loading: lazy                  # default img loading attribute
    decoding: async                # default img decoding attribute
    sets:
        card:
            variations: [card_480, card_768, card_1200]
            default: card_768      # src, width and height of the <img>
            sizes: '(min-width: 75em) 33vw, (min-width: 48em) 50vw, 100vw'
```

Clear the cache: `bin/console cache:clear`.

## Use

```twig
{{ exp_responsive_image(content, 'image', 'card', { alt: 'Team at work', class: 'card__image' }) }}
{{ content|exp_responsive_image('image', 'card', { loading: 'eager', fetchpriority: 'high' }) }}
<img src="..." srcset="{{ exp_image_srcset(content, 'image', 'card') }}" sizes="50vw" alt="">
```

Result (shortened):

```html
<picture>
  <source type="image/avif" srcset=".../card_480__avif/...jpg.avif 480w, ... 1200w" sizes="...">
  <source type="image/webp" srcset=".../card_480__webp/...jpg.webp 480w, ... 1200w" sizes="...">
  <img src=".../card_768/...jpg" srcset="... 480w, ... 768w, ... 1200w" sizes="..."
       width="768" height="512" alt="Team at work" class="card__image" loading="lazy" decoding="async">
</picture>
```

```bash
bin/console exp:image-variations:sets
bin/console exp:image-variations:warm 55 56 --set=card
```

See [doc/USAGE.md](doc/USAGE.md) for every option and [doc/INSTALL.md](doc/INSTALL.md) for details.

## Compatibility

| Platform | PHP | Symfony | Image drivers |
|---|---|---|---|
| Exponential Platform 5.x (Ibexa-5-like DXP), Ibexa DXP / OSS 4.5+ | 7.4 - 8.6 (as the platform allows) | 5.4, 6.4, 7.x | GD, Imagick, Gmagick |

Older installs: eZ Platform 2.5 / 3.x use the `ezplatform.system.<scope>.image_variations` key, `ez_image_alias`
and `ez_render_field`; the filter loaders work there as well, the renderer needs the 4.x contracts.
For the legacy kernel (Exponential 6.x, 4.7, 5.4 legacy) use [exp_image_filters](https://github.com/se7enxweb/exp_image_filters).

## License

GNU General Public License v2.0 or any later version. See [LICENSE](LICENSE).
