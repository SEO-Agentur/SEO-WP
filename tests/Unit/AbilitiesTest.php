<?php
/**
 * Tests for the abilities offered to AI assistants.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seooptimierung\Toolkit\Admin\DuplicateChecker;
use Seooptimierung\Toolkit\Admin\LinkAudit;
use Seooptimierung\Toolkit\Crawl\Redirects;
use Seooptimierung\Toolkit\Support\Abilities;

/**
 * @covers \Seooptimierung\Toolkit\Support\Abilities
 * @covers \Seooptimierung\Toolkit\Admin\DuplicateChecker::stored_report
 * @covers \Seooptimierung\Toolkit\Admin\LinkAudit::report
 */
final class AbilitiesTest extends TestCase {

	/**
	 * Resets the in-memory options store before each test.
	 */
	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['seo_wp_test_options'] = array();
	}

	/**
	 * Both switches are off on a new installation.
	 */
	public function test_everything_is_off_by_default(): void {
		$this->assertFalse( Abilities::enabled() );
		$this->assertFalse( Abilities::writing_enabled() );
	}

	/**
	 * Reading can be on while changing stays off.
	 */
	public function test_reading_does_not_allow_writing(): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_settings'] = array( 'abilities_enabled' => true );

		$this->assertTrue( Abilities::enabled() );
		$this->assertFalse( Abilities::writing_enabled() );
	}

	/**
	 * The writing switch alone does nothing: reading has to be on as well.
	 */
	public function test_writing_needs_reading(): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_settings'] = array( 'abilities_write' => true );

		$this->assertFalse( Abilities::writing_enabled() );

		$GLOBALS['seo_wp_test_options']['seo_wp_settings']['abilities_enabled'] = true;

		$this->assertTrue( Abilities::writing_enabled() );
	}

	/**
	 * A normal redirect is stored with a normalised source and logged out of the 404 list.
	 */
	public function test_create_redirect_stores_a_rule(): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_404_log'] = array();

		$result = ( new Abilities() )->create_redirect(
			array(
				'source' => 'https://example.org/Old-Page/?x=1',
				'target' => '/new-page/',
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( '/Old-Page', $result['source'] );
		$this->assertSame( 301, $result['type'] );
		$this->assertCount( 1, Redirects::all() );
	}

	/**
	 * A status-only redirect keeps no target.
	 */
	public function test_gone_redirect_drops_the_target(): void {
		$result = ( new Abilities() )->create_redirect(
			array(
				'source' => '/gone/',
				'target' => '/somewhere/',
				'type'   => 410,
			)
		);

		$this->assertIsArray( $result );
		$this->assertSame( '', $result['target'] );
	}

	/**
	 * A second rule for the same source is refused.
	 */
	public function test_create_redirect_refuses_a_duplicate_source(): void {
		$abilities = new Abilities();
		$abilities->create_redirect(
			array(
				'source' => '/a/',
				'target' => '/b/',
			)
		);
		$again = $abilities->create_redirect(
			array(
				'source' => '/a',
				'target' => '/c/',
			)
		);

		$this->assertInstanceOf( \WP_Error::class, $again );
		$this->assertSame( 'cyrus_seo_toolkit_exists', $again->get_error_code() );
		$this->assertCount( 1, Redirects::all() );
	}

	/**
	 * A redirect to itself is refused, relative or absolute.
	 */
	public function test_create_redirect_refuses_a_loop(): void {
		$abilities = new Abilities();

		foreach ( array( '/loop', '/loop/', home_url( '/loop/' ) ) as $target ) {
			$result = $abilities->create_redirect(
				array(
					'source' => '/loop/',
					'target' => $target,
				)
			);
			$this->assertInstanceOf( \WP_Error::class, $result, $target );
			$this->assertSame( 'cyrus_seo_toolkit_loop', $result->get_error_code(), $target );
		}

		$this->assertSame( array(), Redirects::all() );
	}

	/**
	 * Targets that are not an address or a path of this site are refused.
	 */
	public function test_create_redirect_refuses_unsafe_targets(): void {
		$abilities = new Abilities();

		foreach ( array( '', 'javascript:alert(1)', '//evil.example/', 'ftp://example.org/', 'new-page' ) as $target ) {
			$result = $abilities->create_redirect(
				array(
					'source' => '/x/',
					'target' => $target,
				)
			);
			$this->assertInstanceOf( \WP_Error::class, $result, $target );
			$this->assertSame( 'cyrus_seo_toolkit_bad_target', $result->get_error_code(), $target );
		}

		$this->assertSame( array(), Redirects::all() );
	}

	/**
	 * Only the known status codes are accepted.
	 */
	public function test_create_redirect_refuses_an_unknown_status(): void {
		$result = ( new Abilities() )->create_redirect(
			array(
				'source' => '/x/',
				'target' => '/y/',
				'type'   => 308,
			)
		);

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'cyrus_seo_toolkit_bad_type', $result->get_error_code() );
	}

	/**
	 * Regular expressions are checked before they are stored.
	 */
	public function test_create_redirect_checks_regular_expressions(): void {
		$abilities = new Abilities();

		$bad = $abilities->create_redirect(
			array(
				'source'   => '(a+)+',
				'target'   => '/y/',
				'is_regex' => true,
			)
		);
		$this->assertInstanceOf( \WP_Error::class, $bad );
		$this->assertSame( 'cyrus_seo_toolkit_bad_pattern', $bad->get_error_code() );

		$good = $abilities->create_redirect(
			array(
				'source'   => '^/old/(.*)$',
				'target'   => '/new/$1',
				'is_regex' => true,
			)
		);
		$this->assertIsArray( $good );
		$this->assertSame( '^/old/(.*)$', $good['source'] );
		$this->assertTrue( $good['is_regex'] );
	}

	/**
	 * Only groups with at least two posts count as duplicates.
	 */
	public function test_duplicate_report_keeps_only_shared_values(): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_duplicate_scan'] = array(
			'scanned_at'   => 1700000000,
			'titles'       => array(
				'Same'  => array( 4, 9 ),
				'Alone' => array( 5 ),
			),
			'descriptions' => array(),
		);

		$report = DuplicateChecker::stored_report();

		$this->assertSame( 1700000000, $report['scanned_at'] );
		$this->assertSame(
			array(
				array(
					'value'    => 'Same',
					'post_ids' => array( 4, 9 ),
				),
			),
			$report['titles']
		);
		$this->assertSame( array(), $report['descriptions'] );
	}

	/**
	 * Without a finished scan the duplicate report is empty and says so.
	 */
	public function test_duplicate_report_without_a_scan(): void {
		$report = DuplicateChecker::stored_report();

		$this->assertSame( 0, $report['scanned_at'] );
		$this->assertSame( array(), $report['titles'] );
	}

	/**
	 * Without an audit the link report is empty.
	 */
	public function test_link_report_without_an_audit(): void {
		$this->assertSame(
			array(
				'scanned_at' => 0,
				'orphans'    => array(),
				'findings'   => array(),
			),
			LinkAudit::report()
		);
	}
}
