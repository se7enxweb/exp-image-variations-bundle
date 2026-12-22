# Usage

## Filters

All three accept a list `[width, height]` or a map. They are used in `filters` of an image variation.

### exp/fill: exact size, cover and crop

```yaml
card_480:
    reference: ~
    filters:
        exp/fill: { width: 480, height: 320, focus: center, use_focal_point: true, upscale: true }
```

| Option | Default | Meaning |
|---|---|---|
| `width`, `height` | required | the exact result size |
| `focus` | `center` | where to keep the crop when no focal point is known: `center`, `top`, `bottom`, `left`, `right`, `top-left`, ... or `[x%, y%]` |
| `use_focal_point` | `true` | use the focal point stored on the image field (see below) |
| `upscale` | `true` | `false`: an image smaller than the box is not enlarged; it is cropped to the box's aspect ratio at its own size |

### exp/scale_min: the shorter side reaches the target

```yaml
hero_1280:
    reference: ~
    filters:
        exp/scale_min: { width: 1280, height: 720, upscale: false }
```

A 1600 x 900 image becomes 1280 x 720, a 900 x 1600 portrait 1280 x 2276 (with `upscale: false`: left
at 900 x 1600). Combine it with `geometry/crop` or use `exp/fill` when the result must be exact.

### exp/pad: exact size without cutting

```yaml
logo_240:
    reference: ~
    filters:
        exp/pad: { width: 240, height: 240, background: '#ffffff', alpha: 0, upscale: false, position: center }
```

`alpha` is the transparency of the background in percent (kept by PNG, WebP and AVIF; JPEG is always opaque).

## Focal point

The image field can carry a focal point in its `additionalData` (`focalPointX`, `focalPointY`, pixels of the
original image). When a variation is generated through `exp_responsive_image`, `exp_image_srcset` or
`exp:image-variations:warm`, `exp/fill` keeps that point in view. Variations generated elsewhere (for example a
plain `ibexa_image_alias` call that comes first) use `focus`. Run the warm command after publishing to be sure.

Setting the point from code:

```php
new \Ibexa\Core\FieldType\Image\Value([
    'inputUri' => $path,
    'alternativeText' => 'A product on a table',
    'additionalData' => ['focalPointX' => 1180, 'focalPointY' => 300],
]);
```

## Variation sets

```yaml
exp_image_variations:
    formats: [avif, webp]
    format_quality: { avif: 60, webp: 80 }
    loading: lazy
    decoding: async
    sets:
        card:
            variations: [card_480, card_768, card_1200]
            default: card_768
            sizes: '(min-width: 75em) 33vw, (min-width: 48em) 50vw, 100vw'
        hero:
            variations: [hero_640, hero_1280]
            formats: [webp]       # only WebP for this set; [] for none
        thumbs: [thumb_120, thumb_240]   # short form: variations only
```

For each variation of a set and each format the bundle adds a variation `<name>__<format>` with the same reference
and filters in every scope that defines the variation, plus a LiipImagine filter set with the format and quality.
Defining `card_480__webp` yourself overrides the derived one.

`default` is the variation used for `src`, `width` and `height` of the `<img>`; without it the middle one is used
(the lower of the two middle ones for an even count). When the default variation cannot be generated, the middle
of the variations that were generated takes its place.
`sizes` tells the browser how wide the image is shown; it must match your CSS.

## Twig

```twig
{{ exp_responsive_image(content, 'image', 'card') }}
{{ exp_responsive_image(content, 'image', 'card', {
    alt: 'Override of the alternative text',
    class: 'card__image',
    id: 'lead-image',
    sizes: '100vw',
    loading: 'eager',          # lazy | eager | auto (auto leaves the attribute out)
    decoding: 'sync',
    fetchpriority: 'high',
    picture: false,            # plain <img srcset> even when formats are available
    formats: ['webp'],         # override the set's formats for this call
    attr: { 'data-zoom': '1' } # any extra attribute
}) }}
{{ content|exp_responsive_image('image', 'card') }}
{{ exp_image_srcset(content, 'image', 'card') }}            {# original format #}
{{ exp_image_srcset(content, 'image', 'card', 'webp') }}    {# WebP twins #}
```

`content` is a repository content object or a Site API content (its inner content is used). The field may be an
image field or an Image Asset field. An empty field renders nothing. Every attribute value is HTML-escaped.

Candidates with the same width (a small original that was not upscaled) appear once in `srcset`.

## Console

```bash
bin/console exp:image-variations:sets [--siteaccess=site]
bin/console exp:image-variations:warm <contentId>... [--set=card] [--field=image] [--siteaccess=site]
```

`sets` exits with 1 when a variation of a set is not defined in `image_variations`.
`warm` exits with 1 when a field/set pair produced nothing.

## Pitfalls

- Variation names are per scope. Define the variations in the scope (or a group) of every siteaccess that renders them.
- `sizes` describes the layout, not the files. A wrong `sizes` makes the browser download too large a file.
- Purging variations with the platform's tools removes the twins too, as they are ordinary variations.
- AVIF encoding is slow; warm the variations after publishing instead of making the first visitor wait.
- With the HTTP cache in front, the page markup and the image files are cached separately; clear both after
  changing the filters of a variation.
