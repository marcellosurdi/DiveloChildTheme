<?php
/**
 * Main child theme setup class.
 *
 * @package Divelo
 */

declare(strict_types=1);

namespace Divelo;

class ChildThemeSetup extends ThemeSetup {
  /**
   * Absolute server path to the child theme directory.
   *
   * @var string
   */
  protected string $child_dir;

	/**
	 * URI to the child theme directory.
	 *
	 * @var string
	 */
  protected string $child_uri;

	/**
	 * Initializes child theme properties and registers WordPress hooks.
	 */
  public function __construct() {
    parent::__construct();

    // Paths always pointing to the child theme directory
    $this->child_dir = get_stylesheet_directory();
    $this->child_uri = get_stylesheet_directory_uri();

    // Localization, loads the child theme's translated strings
    add_action( 'after_setup_theme', [ $this, 'loadDomain' ] );

    // Styles and scripts
    // Enqueues the child theme root stylesheet
    add_action( 'enqueue_block_assets', [ $this, 'enqueueRootStyle' ] );
    // Registers custom block styles for supported Prism languages
    add_action( 'init', [ $this, 'registerLanguages' ] );
    // Enqueues Prism assets only on posts containing a Code block
    add_action( 'wp_enqueue_scripts', [ $this, 'enqueuePrismAssets' ] );
    // Adds Prism attributes and classes to rendered Code blocks
    add_filter( 'render_block', [ $this, 'localizePrism' ], 10, 2 );
  }

  /**
   * Loads the parent and child themes' translated strings.
   *
   * Overrides the parent theme method.
   * 
   * Hooked to 'after_setup_theme'.
   *
   * @return void
   */
  public function loadDomain():void {
    parent::loadDomain();

    load_child_theme_textdomain( 'divelo-child', $this->child_dir . '/languages' );
  }

  /**
   * Enqueues the main stylesheet for both the parent and child themes.
   *
   * Overrides the parent theme method.
   * 
   * Hooked to 'enqueue_block_assets'.
   *
   * @return void
   */
  public function enqueueRootStyle():void {
    // Runs the parent method (registers and enqueues 'dvl-styles')
    parent::enqueueRootStyle();

    // Enqueues the child theme's style.css declaring 'dvl-styles' as a dependency
    wp_enqueue_style(
      'dvl-child-styles',
      $this->child_uri . '/style' . $this->suffix . '.css',
      // Ensures it loads after the parent stylesheet
      [ 'dvl-styles' ],
      // Retrieves the asset version based on its last modification time
      $this->getAssetVersion( $this->child_dir . '/style' . $this->suffix . '.css' )
    );
  }

  /**
   * Registers custom block styles for the Code block to support Prism languages.
   *
   * Hooked to 'init'.
   *
   * @return void
   */
  public function registerLanguages():void {
    $languages = [
      'html'       => 'HTML',
      'css'        => 'CSS',
      'javascript' => 'JavaScript',
      'php'        => 'PHP',
      // Adds or removes the languages used on the blog
      // Updates the corresponding files in assets/prism accordingly
    ];

    foreach ( $languages as $slug => $label ) {
      register_block_style(
        'core/code',
        // Generates the "is-style-*" classes
        [ 'name'  => $slug, 'label' => $label ]
      );
    }
  }

  /**
   * Enqueues Prism CSS and JS assets only when a Code block is present.
   *
   * Hooked to 'wp_enqueue_scripts'.
   *
   * @return void
   */
  public function enqueuePrismAssets():void {
    if ( ! has_block( 'core/code' ) ) {
      return;
    }

    wp_enqueue_style(
      'dvl-prism-css',
      $this->child_uri . '/assets/prism/prism.css',
      [],
      $this->getAssetVersion( $this->child_dir . '/assets/prism/prism.css' )
    );

    wp_enqueue_script(
      'dvl-prism-js',
      $this->child_uri . '/assets/prism/prism.js',
      [],
      $this->getAssetVersion( $this->child_dir . '/assets/prism/prism.js' ),
      // Loads in footer
      true
    );
  }

  /**
   * Modifies the rendered Code block to add Prism attributes, line numbers, and language classes.
   *
   * Hooked to 'render_block'.
   *
   * @param string $block_content The block content about to be appended.
   * @param array  $block The full block, including name and attributes.
   * @return string Updated block HTML content.
   */
  public function localizePrism( string $block_content, array $block ):string {
    if ( $block['blockName'] === 'core/code' ) {
      $processor = new \WP_HTML_Tag_Processor( $block_content );

      if ( $processor->next_tag( 'pre' ) ) {
        // Enables localization for the Copy button
        $processor->set_attribute( 'data-prismjs-copy', __( 'Copy', 'divelo-child' ) );
        $processor->set_attribute( 'data-prismjs-copy-success', __( 'Copied!', 'divelo-child' ) );
        $processor->set_attribute( 'data-prismjs-copy-error', __( 'Press Ctrl+C to copy', 'divelo-child' ) );

        // Adds the class required to display code line numbers
        $processor->add_class( 'line-numbers' );

        // Creates the language-* class from is-style-*
        $class_name = $block['attrs']['className'] ?? '';
        if ( preg_match( '/\bis-style-([a-z0-9-]+)\b/', $class_name, $matches ) ) {
          $processor->add_class( 'language-' . $matches[1] );
        }
      }

      return $processor->get_updated_html();
    }

    return $block_content;
  }
}
