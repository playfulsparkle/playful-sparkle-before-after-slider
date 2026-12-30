# Changelog

## 1.0.5

- Removed obsolete WordPress 6.6/6.7 translation fallback code.
- Removed legacy JavaScript media-query and SVG compatibility branches.
- Removed weak, inferred, and timing-sensitive test cases while retaining direct security and functionality coverage.

## 1.0.4

- Improved slider teardown by removing pointer, keyboard, image, viewport, and animation listeners and observers when a slider is removed or reinitialized.

## 1.0.3

- Added an opt-in, one-time introductory animation that runs after viewport entry and waits for both comparison images to load.
- Smoothed and slowed the introductory animation, keeping the divider and image reveal synchronized.
- Added the `intro_animation` shortcode option.
- Repaired dynamic slider initialization and removed-slider cleanup to prevent duplicate listeners and observers.

## 1.0.2

- Added shortcode support for Elementor, Divi, WPBakery, Bricks, Beaver Builder, and other shortcode-compatible editors.
- Added before and after labels with independent positions and text/background colors.
- Added expanded image resolution, scale, focal point, and aspect-ratio controls.
- Fixed aspect-ratio behavior and resolved a contain-mode issue where the after image could leak through the before image.
- Fixed block preview background rendering.
- Restricted shortcode image inputs to attachment IDs and paths or URLs under the configured uploads URL.

## 1.0.1

- Code cleanup.
- Updated accessibility support and repository configuration.
- Removed the PHPUnit cache from the repository.
- Fixed WordPress coding and naming conventions.
- Fixed CSS linting and the repository URL.
- Fixed subsequent `wp-env` runs receiving configuration.

## 1.0.0

- Initial release.
