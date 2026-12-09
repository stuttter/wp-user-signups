<?php
/**
 * Focused registration check for the WordPress Icons API path.
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['wpus_icon_test'] = array();

function __( $text, $domain = 'default' ) {
	return $text;
}

function wp_is_valid_icon_name( $name ) {
	return true;
}

function wp_register_icon_collection( $slug, $args ) {
	$GLOBALS['wpus_icon_test']['collection'] = array( $slug, $args );
	return true;
}

function wp_register_icon( $name, $args ) {
	$GLOBALS['wpus_icon_test']['icon'] = array( $name, $args );
	return true;
}

function wp_get_icon( $name ) {
	return $GLOBALS['wpus_icon_test']['rendered_icon'] ?? '';
}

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

echo "Menu icon API checks passed.\n";
