# Changelog

## 1.0.0 (2026-12-14)

First release.

- Added: image filter `exp/fill`: exact width x height, cover and crop around a focus keyword, a percentage, or
  the focal point stored on the image field.
- Added: image filter `exp/scale_min`: the shorter side reaches the target, optional no-upscale.
- Added: image filter `exp/pad`: exact width x height, whole image kept, background color and transparency.
- Added: variation sets (`exp_image_variations.sets`) with `default`, `sizes` and per-set formats.
- Added: automatic AVIF and WebP twins of every set variation, with the right file extension; formats the image
  driver cannot write are skipped.
- Added: Twig function and filter `exp_responsive_image` (img srcset or picture, width, height, loading,
  decoding, fetchpriority, escaped attributes) and function `exp_image_srcset`.
- Added: image field and Image Asset field support.
- Added: console commands `exp:image-variations:sets` and `exp:image-variations:warm`.
