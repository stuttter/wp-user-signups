<?php
/**
 * Focused registration check for the WordPress Icons API path.
 *
 * @package WP_User_Signups
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['wpus_icon_test'] = array();

/**
 * Return an untranslated string.
 *
 * @param string $text   Source text.
 * @param string $domain Text domain.
 * @return string
 */
function __( $text, $domain = 'default' ) {
	$GLOBALS['wpus_icon_test']['translation_domain'] = $domain;
	return $text;
}

/**
 * Validate the expected registered icon name.
 *
 * @param string $name Icon name.
 * @return bool
 */
function wp_is_valid_icon_name( $name ) {
	return 'wp-user-signups/user-signup' === $name;
}

/**
 * Record icon collection registration.
 *
 * @param string $slug Collection slug.
 * @param array  $args Collection arguments.
 * @return bool
 */
function wp_register_icon_collection( $slug, $args ) {
	$GLOBALS['wpus_icon_test']['collection'] = array( $slug, $args );
	return true;
}

/**
 * Record icon registration.
 *
 * @param string $name Icon name.
 * @param array  $args Icon arguments.
 * @return bool
 */
function wp_register_icon( $name, $args ) {
	$GLOBALS['wpus_icon_test']['icon'] = array( $name, $args );
	return true;
}

/**
 * Return the configured rendered icon.
 *
 * @param string $name Icon name.
 * @return string
 */
function wp_get_icon( $name ) {
	return 'wp-user-signups/user-signup' === $name
		? $GLOBALS['wpus_icon_test']['rendered_icon'] ?? ''
		: '';
}

/**
 * Return the plugin path.
 *
 * @return string
 */
function wp_signups_get_plugin_path() {
	return dirname( __DIR__ ) . '/wp-user-signups/';
}

require_once dirname( __DIR__ ) . '/wp-user-signups/includes/functions/admin.php';

wp_signups_register_icons();

if ( 'wp-user-signups' !== $GLOBALS['wpus_icon_test']['collection'][0] ) {
	throw new RuntimeException( 'The icon collection name is incorrect.' );
}

if ( 'wp-user-signups/user-signup' !== $GLOBALS['wpus_icon_test']['icon'][0] ) {
	throw new RuntimeException( 'The icon name is incorrect.' );
}

$icon_file = $GLOBALS['wpus_icon_test']['icon'][1]['file_path'];
$xml       = simplexml_load_file( $icon_file );
if ( false === $xml || 'svg' !== $xml->getName() || '0 0 24 24' !== (string) $xml['viewBox'] ) {
	throw new RuntimeException( 'The registered icon is not a valid 24 by 24 SVG.' );
}

if ( 'dashicons-flag' !== wp_signups_get_menu_icon() ) {
	throw new RuntimeException( 'An unreadable registered icon did not fall back to the Dashicon.' );
}

$GLOBALS['wpus_icon_test']['rendered_icon'] = '<svg></svg>';
if ( 'wp-user-signups/user-signup' !== wp_signups_get_menu_icon() ) {
	throw new RuntimeException( 'The registered SVG icon was not selected.' );
}

return true;
