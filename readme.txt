=== Playful Sparkle Before/After Slider ===
Contributors: playfulsparkle
Tags: before after, comparison, gutenberg, image, slider
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create accessible before-and-after image comparisons in a responsive Gutenberg block with horizontal, vertical, or diagonal layouts.

== Description ==

Playful Sparkle Before/After Slider is a native Gutenberg block for comparing two Media Library images with an interactive divider. Choose horizontal, vertical, or diagonal movement and configure each image and the comparison frame. Visitors can use a mouse, touch screen, pen, or keyboard.

WordPress generates responsive image markup, including srcset, sizes, and image dimensions. The block provides independent resolution, scale, and focal point controls, plus labels, a caption, lazy loading, and an optional introductory animation. It supports wide and full alignment, custom anchors, and margin spacing. A shortcode is available for editors that process WordPress shortcodes.

== Features ==

* Horizontal, vertical, and diagonal image comparisons.
* Mouse, touch, pen, click, tap, and keyboard interaction.
* Media Library image selection with WordPress responsive image output.
* Separate image resolution, Cover or Contain scaling, and focal point controls.
* Shared aspect ratios: Original, Square (1:1), Standard (4:3), Portrait (3:4), Classic Portrait (2:3), Wide (16:9), and Tall (9:16).
* Adjustable starting position, border radius, drag handle size, divider width, divider and thumb colour, and arrow icon colour.
* Optional before and after labels with independent positions and shared text and background colours.
* One alternative text description for the complete comparison and an optional figure caption.
* Optional lazy loading for both images and an optional one-time introductory animation that respects reduced-motion preferences.
* Wide and full block alignment, custom anchors, and margin spacing.
* Keyboard slider semantics after JavaScript initializes, visible focus styling, and forced-colors support.

== Installation ==

1. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin, or install the plugin folder in /wp-content/plugins/.
2. Activate Playful Sparkle Before/After Slider.
3. Edit a post or page and insert the Before/After Slider block.
4. Select the before and after images.
5. Configure the image, slider, description, and label settings, then publish the page.

== Block Settings ==

= Images =

Select or replace the before and after images. Choose one aspect ratio for the shared comparison frame: Original, Square (1:1), Standard (4:3), Portrait (3:4), Classic Portrait (2:3), Wide (16:9), or Tall (9:16). You can enable lazy loading for both images or disable it to load them immediately. The optional introductory animation is disabled by default. When enabled, it runs once after the slider enters the viewport and both images have loaded. It respects reduced-motion preferences and is cancelled after visitor interaction.

The after image defines the frame height; the before image is overlaid and clipped at the divider. Each image has independent resolution, scale, and focal point settings.

= Before image and After image =

* Resolution: Choose a registered WordPress image size, including Full Size. It affects front-end markup; the editor preview continues to use the selected image URL.
* Scale: Cover fills the area and may crop; Contain shows the complete image and can leave bands where the other image is visible.
* Focal point: Set independent horizontal and vertical positions for each image. Values are stored as percentages.

= Description =

* Alt text: One description for the complete comparison. The after image receives this description; the before image uses an empty alt value to avoid duplicate announcements.
* Caption: Optional text displayed below the comparison as a figure caption.

= Slider settings =

* Orientation: Horizontal, Vertical, or Diagonal.
* Starting position: From 0% to 100%, controlling how much of the before image is visible on load.
* Border radius: From 0 to 100 pixels.
* Drag thumb size: From 24 to 96 pixels. A size of 44 pixels or larger is recommended for touch screens.
* Divider width: From 1 to 12 pixels.
* Handle colors: One colour for the divider and thumb, and a separate colour for the directional arrow icon.

= Labels =

Enable the before and after labels and enter their text separately. Set each label position independently to Top, Center, or Bottom. The text colour and background colour apply to both labels.

== Shortcode ==

The plugin registers a standard WordPress shortcode for page builders and other editors that process WordPress shortcodes. Use a dedicated shortcode element or another module that executes shortcode syntax:

`[playful-sparkle-before-after-slider before_image="145" after_image="146" orientation="horizontal" position="50"]`

Both before_image and after_image are required. Each accepts an existing image attachment ID, a root-relative path under the current site's configured uploads URL, or an HTTP(S) URL under that same uploads URL. The reference must resolve to one existing image attachment. External URLs are rejected and never fetched. If either image cannot be resolved, the shortcode outputs no slider.

Optional attributes:

* Content: alt and caption.
* Image sizes: size_slug (default large) applies to both images; before_size_slug and after_size_slug override it.
* Aspect ratio: aspect_ratio accepts original, 1:1, 4:3, 3:4, 2:3, 16:9, or 9:16.
* Image display: before_scale and after_scale accept cover or contain. The four before_focal_left, before_focal_top, after_focal_left, and after_focal_top values set focal positions from 0 to 100 (default 50).
* Loading and animation: lazy_load is true by default; set false for eager loading. intro_animation is false by default.
* Divider: orientation accepts horizontal, vertical, or diagonal (default horizontal). position ranges from 0 to 100 (default 50). border_radius ranges from 0 to 100 px (default 0), thumb_size from 24 to 96 px (default 44), and divider_width from 1 to 12 px (default 3).
* Colours: handle_color and icon_color accept hex colours for the divider/thumb and arrow icon. label_text_color and label_background_color set the shared label colours.
* Labels: labels_enabled is false by default; before_label and after_label set the text. before_label_position and after_label_position accept top, center, or bottom.

== Visitor Interaction ==

Visitors can drag the handle with a mouse, touch screen, or pen. Clicking or tapping the comparison also sets the divider position.

* Horizontal: Left Arrow decreases the value; Right Arrow increases it.
* Vertical: Down Arrow decreases the value; Up Arrow increases it.
* Diagonal: Left or Down Arrow decreases the value; Right or Up Arrow increases it.
* Larger steps: Shift + Arrow changes the value by 10 percentage points. Page Up increases it by 10 points; Page Down decreases it by 10 points.
* Limits: Home sets the value to 0%; End sets it to 100%.

== Accessibility ==

After JavaScript initializes, the front-end handle exposes slider semantics, a localized accessible name, the current comparison value, orientation where applicable, keyboard instructions, and supported key shortcuts. A visible focus indicator and forced-colors styling are included.

Before JavaScript initializes, the images and optional caption remain available as static content. The single alt text value is applied to the after image, while the before image is treated as decorative to avoid duplicate announcements.

Accessibility also depends on the selected images and the context in which the block is used. Test the comparison with the browsers and assistive technologies relevant to your site.

== Frequently Asked Questions ==

= Can I use the slider outside the Gutenberg editor? =

Yes. Use the shortcode in a page builder or other editor that processes standard WordPress shortcodes.

= Can I use images hosted on an external domain? =

No. Shortcode image references must resolve to existing attachments under the current site's configured uploads URL. The plugin does not download remote images.

== Source Code ==

The human-readable source code for the compiled plugin assets, together with the build configuration and development workflow, is maintained in the public GitHub repository:
https://github.com/playfulsparkle/playful-sparkle-before-after-slider

== Support ==

For support and reproducible bug reports, use the GitHub issue tracker:
https://github.com/playfulsparkle/playful-sparkle-before-after-slider/issues

For other enquiries, contact hello@playfulsparkle.com.

== Changelog ==

= 1.0.5 =
* Removed obsolete WordPress and JavaScript compatibility fallbacks.

== License ==

GPL-2.0-or-later.
