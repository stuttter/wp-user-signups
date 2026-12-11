<?php

/**
 * User Sign-ups Capabilities
 *
 * @package Plugins/Signups/Capabilities
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/**
 * Map signup meta capabilites
 *
 * @since 1.0.0
 *
 * @param array  $caps    Primitive capabilities.
 * @param string $cap     Requested capability.
 * @param int    $user_id User ID.
 * @param array  $args    Additional arguments.
 *
 * @phpstan-param array<int, string> $caps
 * @phpstan-param array<int, mixed> $args
 * @phpstan-return array<int, string>
 *
 * @return array<int, string>
 */
function wp_signups_map_meta_cap( $caps = array(), $cap = '', $user_id = 0, $args = array() ) {

	// Maybe map to 'manage_options' for single-site installations
	switch ( $cap ) {

		// All
		case 'create_signups' :
		case 'edit_signups' :
		case 'manage_signups' :

		// Single
		case 'activate_signup' :
		case 'delete_signup' :
		case 'edit_signup' :
		case 'resend_signup' :
			$caps = is_multisite()
				? array( $cap )
				: array( 'manage_options' );
	}

	// Filter and return
	return apply_filters( 'wp_signups_map_meta_cap', $caps, $cap, $user_id, $args );
}

/**
 * Whether the current user may enter site details for a signup.
 *
 * Allowed on multisite when the user can create sites, or when the network
 * registration setting lets new users register both an account and a site.
 *
 * @since 5.2.0
 *
 * @return bool
 */
function wp_signups_current_user_can_create_sites() {
	if ( ! wp_signups_is_multisite() ) {
		return false;
	}

	if ( current_user_can( 'create_sites' ) ) {
		return true;
	}

	/** This filter is documented in wp-signup.php */
	$active_signup = apply_filters( 'wpmu_active_signup', get_site_option( 'registration', 'none' ) );

	return 'all' === $active_signup;
}
