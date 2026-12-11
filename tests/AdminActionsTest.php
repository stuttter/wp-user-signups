<?php

use PHPUnit\Framework\TestCase;

function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $value ) );
}

function wp_unslash( $value ) {
	return $value;
}

function check_admin_referer( $action ) {
	$result = wpus_test_call( __FUNCTION__, array( $action ) );
	if ( $result instanceof Throwable ) {
		throw $result;
	}

	return null === $result ? true : $result;
}

/**
 * Test whether the current user has a capability.
 *
 * @param string $capability Capability name.
 * @param mixed  ...$args    Additional capability arguments.
 * @return bool
 */
function current_user_can( $capability, ...$args ) {
	return (bool) wpus_test_call( __FUNCTION__, array_merge( array( $capability ), $args ) );
}

/**
 * Get a network option from the test harness.
 *
 * @param string $option        Option name.
 * @param mixed  $default_value Default value.
 * @return mixed
 */
function get_site_option( $option, $default_value = false ) {
	$result = wpus_test_call( __FUNCTION__, array( $option, $default_value ) );

	return null === $result ? $default_value : $result;
}

require_once dirname( __DIR__ ) . '/wp-user-signups/includes/functions/admin.php';
require_once dirname( __DIR__ ) . '/wp-user-signups/includes/functions/capabilities.php';

final class AdminActionsTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['wpus_test'] = array();
		$_GET                 = array();
		$_POST                = array();
		$_REQUEST             = array();
	}

	public function test_bulk_action_nonce_is_verified_with_the_list_table_action(): void {
		wp_signups_check_action_nonce( 'delete' );

		$this->assertSame(
			array( 'signups-bulk' ),
			$GLOBALS['wpus_test']['calls']['check_admin_referer'][0]
		);
	}

	public function test_invalid_bulk_action_nonce_stops_before_signup_lookup(): void {
		$_REQUEST = array(
			'bulk_action' => 'delete',
			'signup_ids'  => array( '7' ),
		);
		$GLOBALS['wpus_test']['returns']['check_admin_referer'] = new RuntimeException( 'Invalid nonce.' );

		try {
			wp_signups_handle_actions();
			$this->fail( 'The bulk action continued after nonce verification failed.' );
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'Invalid nonce.', $exception->getMessage() );
			$this->assertSame(
				array( 'signups-bulk' ),
				$GLOBALS['wpus_test']['calls']['check_admin_referer'][0]
			);
		}
	}

	public function test_form_actions_keep_their_dedicated_nonce_paths(): void {
		wp_signups_check_action_nonce( 'add' );
		wp_signups_check_action_nonce( 'edit' );

		$this->assertArrayNotHasKey( 'check_admin_referer', $GLOBALS['wpus_test']['calls'] ?? array() );
	}

	/**
	 * Give the current user a capability in the test harness.
	 *
	 * @param string $granted Capability to grant.
	 */
	private function grant_capability( string $granted ): void {
		$GLOBALS['wpus_test']['callbacks']['current_user_can'] = static function ( $capability ) use ( $granted ) {
			return $granted === $capability;
		};
	}

	/** Users with the create_sites capability can add site details. */
	public function test_user_with_create_sites_can_add_site_details(): void {
		$GLOBALS['wpus_test']['multisite']                  = true;
		$GLOBALS['wpus_test']['returns']['get_site_option'] = 'none';
		$this->grant_capability( 'create_sites' );

		$this->assertTrue( wp_signups_current_user_can_create_sites() );
	}

	/** Network registration that allows sites and users permits site details. */
	public function test_registration_allowing_sites_and_users_permits_site_details(): void {
		$GLOBALS['wpus_test']['multisite']                  = true;
		$GLOBALS['wpus_test']['returns']['get_site_option'] = 'all';

		$this->assertTrue( wp_signups_current_user_can_create_sites() );
		$this->assertSame(
			array( 'registration', 'none' ),
			$GLOBALS['wpus_test']['calls']['get_site_option'][0]
		);
	}

	/**
	 * Other registration settings do not permit site details without create_sites.
	 *
	 * @dataProvider data_registration_settings_without_new_user_sites
	 *
	 * @param string $registration Network registration setting.
	 */
	public function test_other_registration_settings_deny_site_details( string $registration ): void {
		$GLOBALS['wpus_test']['multisite']                  = true;
		$GLOBALS['wpus_test']['returns']['get_site_option'] = $registration;

		$this->assertFalse( wp_signups_current_user_can_create_sites() );
	}

	/**
	 * Registration settings that do not allow new users to register sites.
	 *
	 * @return array<string, array{0: string}>
	 */
	public function data_registration_settings_without_new_user_sites(): array {
		return array(
			'none' => array( 'none' ),
			'user' => array( 'user' ),
			'blog' => array( 'blog' ),
		);
	}

	/** The core wpmu_active_signup filter applies to the registration setting. */
	public function test_registration_setting_respects_wpmu_active_signup_filter(): void {
		$GLOBALS['wpus_test']['multisite'] = true;
		$GLOBALS['wpus_test']['returns']   = array(
			'get_site_option'                  => 'none',
			'apply_filters:wpmu_active_signup' => 'all',
		);

		$this->assertTrue( wp_signups_current_user_can_create_sites() );
	}

	/** Site details are never available on single-site installations. */
	public function test_single_site_does_not_permit_site_details(): void {
		$GLOBALS['wpus_test']['returns']['get_site_option'] = 'all';
		$this->grant_capability( 'create_sites' );

		$this->assertFalse( wp_signups_current_user_can_create_sites() );
	}

	/** Submitted site details are dropped when the user cannot create sites. */
	public function test_submitted_site_fields_are_removed_without_permission(): void {
		$GLOBALS['wpus_test']['multisite']                  = true;
		$GLOBALS['wpus_test']['returns']['get_site_option'] = 'user';

		$this->assertSame(
			array(
				'user_login' => 'newuser',
				'user_email' => 'new@example.test',
			),
			wp_signups_filter_submitted_site_fields(
				array(
					'domain'     => 'site.example.test',
					'path'       => '/new/',
					'title'      => 'New site',
					'user_login' => 'newuser',
					'user_email' => 'new@example.test',
				)
			)
		);
	}

	/** Submitted site details are kept when the user can create sites. */
	public function test_submitted_site_fields_are_kept_with_permission(): void {
		$GLOBALS['wpus_test']['multisite'] = true;
		$this->grant_capability( 'create_sites' );

		$values = array(
			'domain'     => 'site.example.test',
			'path'       => '/new/',
			'title'      => 'New site',
			'user_login' => 'newuser',
		);

		$this->assertSame( $values, wp_signups_filter_submitted_site_fields( $values ) );
	}

	/**
	 * Verify the Dashicon fallback when the Icons API is unavailable.
	 */
	public function test_menu_icon_uses_dashicon_fallback_without_icons_api(): void {
		$this->assertFalse( function_exists( 'wp_is_valid_icon_name' ) );
		$this->assertSame( 'dashicons-flag', wp_signups_get_menu_icon() );
	}
}
