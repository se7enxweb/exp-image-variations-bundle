# Install

1. Require the package:

   ```bash
   composer require se7enxweb/exp-image-variations-bundle
   ```

2. Register the bundle in `config/bundles.php` (Symfony Flex adds the line for you):

   ```php
   Se7enxweb\ExpImageVariationsBundle\ExpImageVariationsBundle::class => ['all' => true],
   ```

   It must load after the platform's core bundle and LiipImagineBundle, which is the case when it is appended.

3. Define the image variations that use the new filters under `ibexa.system.<scope>.image_variations`, and the
   variation sets under `exp_image_variations.sets` (see [USAGE.md](USAGE.md)). A complete example:

   ```yaml
   # config/packages/exp_image_variations.yaml
   ibexa:
       system:
           site_group:
               image_variations:
                   card_480:  { reference: ~, filters: { exp/fill: { width: 480,  height: 320 } } }
                   card_768:  { reference: ~, filters: { exp/fill: { width: 768,  height: 512 } } }
                   card_1200: { reference: ~, filters: { exp/fill: { width: 1200, height: 800 } } }

   exp_image_variations:
       sets:
           card:
               variations: [card_480, card_768, card_1200]
               sizes: '(min-width: 48em) 50vw, 100vw'
   ```

4. Clear the cache and check the result:

   ```bash
   bin/console cache:clear
   bin/console exp:image-variations:sets
   ```

   The command shows the image driver (`liip_imagine.driver`: gd, imagick or gmagick) and whether it can write
   AVIF and WebP. GD needs PHP 8.1+ built with libavif for AVIF; Imagick needs an ImageMagick with an AVIF delegate.

5. Optional: generate the variations of existing content ahead of time:

   ```bash
   bin/console exp:image-variations:warm 52 53 54
   ```

## Web server

Variation files are served as static files like any other image variation. Make sure the web server sends
`image/avif` for `.avif` (Apache 2.4.x with a current `mime.types` and nginx 1.21+ do).

## Uninstall

Remove the bundle line, the `exp_image_variations` configuration and the variations that use `exp/*` filters, then
clear the cache. Purge the generated files with the platform's image variation purge if you like.
