<?php
/**
 * Tests for the recommended setup.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Support\RecommendedSetup;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Support\RecommendedSetup
 */
final class RecommendedSetupTest extends TestCase {

	/**
	 * Settings that are on by default while never saved count as done.
	 */
	public function test_runtime_defaults_count_as_already_set(): void {
		$plan = RecommendedSetup::plan( array(), array() );
		$done = array_column( $plan['done'], 'key' );

		$this->assertContains( 'enable_llms_txt', $done );
		$this->assertContains( 'auto_redirect_slug_change', $done );
		$this->assertContains( 'attachment_handling', $done );
		$this->assertContains( 'remove_wp_version', array_column( $plan['changes'], 'key' ) );
	}

	/**
	 * The old single security switch counts for the new header keys.
	 */
	public function test_legacy_security_switch_is_respected(): void {
		$plan = RecommendedSetup::plan( array( 'enable_security_headers' => true ), array() );

		$this->assertContains( 'sec_x_frame_options', array_column( $plan['done'], 'key' ) );
	}

	/**
	 * Only ticked catalogue keys change, with the catalogue's value; unknown
	 * keys from the request are ignored.
	 */
	public function test_apply_changes_only_selected_catalogue_keys(): void {
		$result = RecommendedSetup::apply(
			array( 'disable_emojis' => false ),
			array(),
			array( 'disable_emojis', 'remove_wp_version', 'sec_hsts', 'js_combine' )
		);

		$this->assertTrue( $result['settings']['disable_emojis'] );
		$this->assertTrue( $result['settings']['remove_wp_version'] );
		$this->assertArrayNotHasKey( 'sec_hsts', $result['settings'] );
		$this->assertArrayNotHasKey( 'js_combine', $result['settings'] );
		$this->assertEqualsCanonicalizing( array( 'disable_emojis', 'remove_wp_version' ), array_keys( $result['backup'] ) );
	}

	/**
	 * Undo restores previous values, removes keys that did not exist, and
	 * leaves everything else alone.
	 */
	public function test_undo_restores_only_backed_up_keys(): void {
		$before = array(
			'disable_emojis' => false,
			'separator'      => '|',
		);
		$result = RecommendedSetup::apply( $before, array(), array( 'disable_emojis', 'remove_wp_version' ) );

		$changed              = $result['settings'];
		$changed['separator'] = '-';

		$after = RecommendedSetup::undo( $changed, $result['backup'] );

		$this->assertFalse( $after['disable_emojis'] );
		$this->assertArrayNotHasKey( 'remove_wp_version', $after );
		$this->assertSame( '-', $after['separator'] );
	}

	/**
	 * XML-RPC is not ticked in advance while Jetpack is active; author
	 * archives are only ticked for a single author.
	 */
	public function test_preselection_depends_on_the_site(): void {
		$preselect = static function ( array $site, string $key ): bool {
			foreach ( RecommendedSetup::catalogue( $site ) as $item ) {
				if ( $key === $item['key'] ) {
					return $item['preselect'];
				}
			}
			return false;
		};

		$this->assertTrue( $preselect( array(), 'disable_xmlrpc' ) );
		$this->assertFalse( $preselect( array( 'jetpack' => true ), 'disable_xmlrpc' ) );
		$this->assertFalse( $preselect( array(), 'disable_author_archives' ) );
		$this->assertTrue( $preselect( array( 'single_author' => true ), 'disable_author_archives' ) );
	}

	/**
	 * Settings that can break a site are never part of the catalogue.
	 */
	public function test_risky_settings_are_not_in_the_catalogue(): void {
		$keys = array_column( RecommendedSetup::catalogue( array() ), 'key' );

		foreach ( array( 'css_combine', 'js_combine', 'js_defer', 'defer_noncritical_css', 'sec_hsts', 'sec_csp', 'force_https', 'restrict_rest_api', 'disable_comments', 'block_ai_crawlers' ) as $risky ) {
			$this->assertNotContains( $risky, $keys );
		}
	}
}
