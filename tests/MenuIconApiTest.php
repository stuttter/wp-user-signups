<?php
/**
 * Tests for the WordPress Icons API integration.
 *
 * @package WP_User_Signups
 */

use PHPUnit\Framework\TestCase;

/**
 * Tests the registered admin menu icon path.
 */
final class MenuIconApiTest extends TestCase {
	/**
	 * Verify registration, fallback, and registered icon selection.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_registered_menu_icon_is_selected_when_renderable(): void {
		$result = require __DIR__ . '/test-menu-icon-api.php';

		$this->assertTrue( $result );
	}
}
