# Playful Sparkle Before/After Slider

A Gutenberg block for interactive before-and-after image comparisons. Visitors can reveal two images with a movable divider, while editors control the orientation, starting position, and appearance from the block sidebar.

**Developer:** [Playful Sparkle](https://playfulsparkle.com/)  
**Source repository:** [github.com/playfulsparkle/playful-sparkle-before-after-slider](https://github.com/playfulsparkle/playful-sparkle-before-after-slider)  
**Support:** [hello@playfulsparkle.com](mailto:hello@playfulsparkle.com)  
**License:** GPL-2.0-or-later  
**Minimum requirements:** WordPress 6.6 and PHP 7.4

## Features

- Horizontal, vertical, and diagonal comparison orientations.
- Pointer interaction for mouse, touch, and pen.
- Click or tap to move the divider to a position.
- Keyboard interaction with orientation-aware arrow keys, Page Up/Down, Home, and End.
- WordPress Media Library selection for both images.
- Server-side rendering with `wp_get_attachment_image()` for responsive image markup (`srcset`, `sizes`, width, and height).
- Selectable WordPress image size and optional lazy loading.
- Configurable starting position, border radius, handle size, divider width, and handle colours.
- One alternative text description and an optional caption for the complete comparison.
- Visible keyboard focus and forced-colors styling.
- No third-party JavaScript dependency on the public-facing interface.

## Requirements

- WordPress 6.6 or later.
- PHP 7.4 or later.
- Node.js 22.19 or later and npm 10.8 or later for development and asset builds.

The Node.js and npm requirements apply only to development. They are not required to install or run the plugin.

## Installation

1. Upload the `playful-sparkle-before-after-slider` folder to `/wp-content/plugins/`, or upload the release ZIP through **Plugins → Add New Plugin → Upload Plugin**.
2. Activate **Playful Sparkle Before/After Slider**.
3. Edit a post or page and insert the **Before/After Slider** block.
4. Select a before image and an after image.
5. Configure the comparison in the block sidebar and publish the page.

## Block settings

| Setting           | Description                                                           |
| ----------------- | --------------------------------------------------------------------- |
| Before image      | The first image in the comparison.                                    |
| After image       | The second image and the image that establishes the frame dimensions. |
| Alternative text  | A single text alternative describing the comparison as a whole.       |
| Caption           | Optional visible text displayed below the comparison.                 |
| Image size        | A registered WordPress image size or Full Size.                       |
| Lazy loading      | Enables or disables lazy loading for both images.                     |
| Orientation       | Horizontal, vertical, or diagonal.                                    |
| Starting position | Initial before/after split from 0% to 100%.                           |
| Border radius     | Frame corner radius from 0 to 100 pixels.                             |
| Handle size       | Handle diameter from 24 to 96 pixels.                                 |
| Divider width     | Divider thickness from 1 to 12 pixels.                                |
| Handle colours    | Colours for the divider/thumb and directional icon.                   |

## Visitor interaction

- **Horizontal:** Left/Right Arrow keys decrease/increase the value.
- **Vertical:** Down/Up Arrow keys decrease/increase the value.
- **Diagonal:** Both arrow-key pairs adjust the value.
- **Larger step:** Shift + Arrow, Page Down, and Page Up change the value by 10 percentage points.
- **Limits:** Home sets 0%; End sets 100%.
- **Pointer:** Drag the handle or click/tap the comparison to move the divider.

## Accessibility notes

The front-end script enhances the handle with slider semantics and keyboard interaction. A visible focus indicator and forced-colors styles are included. Before JavaScript initializes, the comparison images and optional caption remain available as static content.

The alternative text field is intended to describe the comparison as one visual unit. The after image receives the description, while the before image is marked decorative to avoid duplicate announcements. Choose concise, meaningful text that communicates the relevant change.

This documentation describes implemented features; it is not a claim of WCAG certification. Test with the target browsers and assistive technologies as part of release validation.

## Performance and implementation

The block uses server-side rendering through `block.json` and `render.php`. Image HTML is generated with WordPress's `wp_get_attachment_image()` so WordPress can provide registered image sizes, responsive `srcset` and `sizes`, dimensions, and loading attributes.

The front-end interaction is written in vanilla JavaScript and is registered through the block metadata. Front-end assets are associated with the block rather than enqueued globally by the plugin. The editor uses WordPress packages supplied by the WordPress installation.

## Translations

The plugin uses the `playful-sparkle-before-after-slider` text domain and the `/languages` directory. WordPress 6.8 and later use the plugin headers for automatic just-in-time PHP translation loading. On the minimum supported versions, WordPress 6.6 and 6.7, the plugin loads a matching bundled MO file as a fallback when a WordPress.org language-pack file is not present.

The editor script declares `wp-i18n` as a dependency and uses the `textdomain` in `block.json`. WordPress automatically registers script translations for this block. WordPress.org language packs are loaded through the standard WordPress translation locations. For standalone packages, a matching editor translation JSON file in `/languages` is detected and registered from that directory.

The included `.pot` file is a translation template, not an installed translation. A locale must have compiled PHP and JavaScript translation files before translated strings will appear in a standalone package.

## Development

The repository linked above contains the complete source and build toolchain. The WordPress integration workflow is configured to test block registration and server rendering on WordPress 6.6 and 7.2 with `WP_DEBUG` enabled. The workflow mounts the project under the final WordPress.org slug even though the GitHub repository has a shorter name.

### Prerequisites

- Node.js 22.19 or later.
- npm 10.8 or later.
- PHP 7.4 or later for PHP syntax checks and the validation tests.
- A WordPress 6.6+ development site for manual editor testing. The automated integration workflow provisions WordPress 6.6 and 7.2 through `@wordpress/env` with Docker.

### Install development dependencies

```bash
npm ci
```

### Available commands

```bash
npm run build       # Build production assets into build/.
npm start           # Watch source files and rebuild during development.
npm run lint:js     # Lint JavaScript source and tests.
npm run lint:css    # Lint source CSS.
npm test            # Run JavaScript unit tests using Jest bundled by @wordpress/scripts 35.x.
npm run test:watch  # Run JavaScript unit tests in watch mode.
npm run test:php    # Run PHP attribute-validation tests.
npm run make-pot    # Generate the translation template (requires WP-CLI i18n commands).
npm run zip         # Create the WordPress installation ZIP in dist/.
```

The project intentionally pins the `@wordpress/scripts` major line to 35.x for this development cycle. Version 35 includes Jest 30 and the WordPress Jest preset. A separate direct `jest` dependency is not required. Do not add Vitest while using the `test-unit-js` command from this toolchain.

Use `npm ci` to install the exact versions recorded in `package-lock.json`. Commit both `package.json` and `package-lock.json` when dependencies change.

### Source layout

```text
src/
  block.json                 Block metadata and attribute schema
  edit.js                    Gutenberg editor interface
  index.js                   Block registration entry point
  render.php                 Server-side block rendering
  validate.php               Server-side attribute validation helpers
  view.js                    Front-end interaction
  geometry.js                Diagonal comparison geometry
  pointer-lifecycle.js       Pointer update lifecycle helper
  style.css                  Front-end styles
  editor.css                 Editor-only styles
  *.test.js                  JavaScript unit tests

tests/
  validate.test.php          PHP validation tests

build/                       Compiled production assets
languages/                   Translation template
scripts/                     Development and release scripts
```

### Release build

Build and test before packaging:

```bash
npm ci
npm run build
npm run lint:js
npm run lint:css
npm test
npm run test:php
npm run zip
```

Inspect the generated `dist/playful-sparkle-before-after-slider.zip` and confirm that it contains the top-level `playful-sparkle-before-after-slider/` directory, compiled assets, `src/validate.php`, source files, `readme.txt`, and `LICENSE`. ZIP entries are written with forward-slash separators on every operating system. Never distribute a package with an empty or incomplete `build/` directory.

## Source repository

The complete development repository, including `package.json`, `package-lock.json`, build scripts, tests, and GitHub Actions workflows, is available at [github.com/playfulsparkle/playful-sparkle-before-after-slider](https://github.com/playfulsparkle/playful-sparkle-before-after-slider).

## Support and contributions

For support or to report a reproducible defect, email [hello@playfulsparkle.com](mailto:hello@playfulsparkle.com). Include the WordPress version, PHP version, browser, steps to reproduce, and any relevant accessibility technology when reporting an issue.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
