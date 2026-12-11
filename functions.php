<?php
/**
 * Child theme functions and definitions.
 *
 * @package Divelo
 */

declare(strict_types=1);

namespace Divelo;

// Prevents automatic instantiation in the parent theme
define( 'DIVELO_CHILD_LOADED', true );

// Loads the parent theme class (using get_template_directory)
require_once get_template_directory() . '/classes/ThemeSetup.php';

// Loads the parent theme class (using get_template_directory)
require_once get_stylesheet_directory() . '/classes/ChildThemeSetup.php';

// Instantiates only the child class
new ChildThemeSetup();