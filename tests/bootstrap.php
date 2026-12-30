<?php
/**
 * PHPUnit bootstrap for the plugin's isolated unit tests.
 *
 * Defines the WordPress guard and loads source helpers without requiring a
 * complete WordPress installation.
 *
 * @package playful-sparkle-before-after-slider
 */

define( 'ABSPATH', dirname( __DIR__ ) . DIRECTORY_SEPARATOR );

require_once dirname( __DIR__ ) . '/src/validate.php';
require_once dirname( __DIR__ ) . '/src/image-resolver.php';
