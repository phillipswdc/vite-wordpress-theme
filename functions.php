<?php
/**
 * Theme bootstrap.
 *
 * @package vite-wordpress-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'VITE_WP_THEME_VERSION' ) ) {
	define( 'VITE_WP_THEME_VERSION', '1.0.0' );
}

if ( ! defined( 'VITE_WP_THEME_DEV_ORIGIN' ) ) {
	define( 'VITE_WP_THEME_DEV_ORIGIN', 'http://localhost:5173' );
}

/**
 * Register theme support and nav menus.
 */
function vite_wp_theme_setup() {
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'search-form',
			'style',
			'script',
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'vite-wordpress-theme' ),
			'footer'  => __( 'Footer Menu', 'vite-wordpress-theme' ),
		)
	);
}
add_action( 'after_setup_theme', 'vite_wp_theme_setup' );

/**
 * True when the Vite dev server is running. The plugin in vite.config.js writes
 * a `.vite-dev-server` flag file on `vite` start and removes it on close.
 */
function vite_wp_theme_is_dev() {
	return file_exists( get_template_directory() . '/.vite-dev-server' );
}

/**
 * Read the Vite manifest entry for a given source key.
 *
 * @param string $entry e.g. 'src/main.css' or 'src/vue/main.js'.
 * @return array{file?:string,css?:string} URLs for the built entry and its first CSS sibling.
 */
function vite_wp_theme_manifest_entry( $entry ) {
	static $manifest = null;

	if ( null === $manifest ) {
		$path = get_template_directory() . '/dist/.vite/manifest.json';
		if ( ! file_exists( $path ) ) {
			$manifest = array();
		} else {
			$decoded  = json_decode( file_get_contents( $path ), true );
			$manifest = is_array( $decoded ) ? $decoded : array();
		}
	}

	if ( ! isset( $manifest[ $entry ] ) ) {
		return array();
	}

	$base = trailingslashit( get_template_directory_uri() . '/dist' );
	$data = $manifest[ $entry ];
	$out  = array();

	if ( ! empty( $data['file'] ) ) {
		$out['file'] = $base . $data['file'];
	}
	if ( ! empty( $data['css'][0] ) ) {
		$out['css'] = $base . $data['css'][0];
	}

	return $out;
}

/**
 * Inject Vite client + CSS entry while the dev server is running.
 */
function vite_wp_theme_inject_dev_head() {
	if ( ! vite_wp_theme_is_dev() ) {
		return;
	}
	$origin = esc_url( VITE_WP_THEME_DEV_ORIGIN );
	echo "\n\t<script type=\"module\" src=\"{$origin}/@vite/client\"></script>\n";
	echo "\t<script type=\"module\" src=\"{$origin}/src/main.css\"></script>\n";
}
add_action( 'wp_head', 'vite_wp_theme_inject_dev_head', 1 );

/**
 * Inject the Vue entry while the dev server is running.
 */
function vite_wp_theme_inject_dev_footer() {
	if ( ! vite_wp_theme_is_dev() ) {
		return;
	}
	$origin = esc_url( VITE_WP_THEME_DEV_ORIGIN );
	echo "\n\t<script type=\"module\" src=\"{$origin}/src/vue/main.js\"></script>\n";
}
add_action( 'wp_footer', 'vite_wp_theme_inject_dev_footer', 1 );

/**
 * Enqueue the production build when the dev server is not running.
 */
function vite_wp_theme_enqueue_assets() {
	if ( vite_wp_theme_is_dev() ) {
		return;
	}

	$css = vite_wp_theme_manifest_entry( 'src/main.css' );
	if ( ! empty( $css['file'] ) ) {
		wp_enqueue_style( 'vite-wp-theme', $css['file'], array(), null );
	}

	$vue = vite_wp_theme_manifest_entry( 'src/vue/main.js' );
	if ( ! empty( $vue['file'] ) ) {
		wp_enqueue_script_module(
			'vite-wp-theme-vue',
			$vue['file'],
			array(),
			null,
			array( 'in_footer' => true )
		);
		if ( ! empty( $vue['css'] ) ) {
			wp_enqueue_style( 'vite-wp-theme-vue', $vue['css'], array(), null );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'vite_wp_theme_enqueue_assets' );
