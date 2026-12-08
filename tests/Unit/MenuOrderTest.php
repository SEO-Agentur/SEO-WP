<?php
/**
 * Tests for the order of the plugin's submenu.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Admin\MenuOrder;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Admin\MenuOrder
 */
final class MenuOrderTest extends TestCase {

	/**
	 * Settings comes first, tab shortcuts follow the tab order, tools after.
	 */
	public function test_sorts_registration_order_into_menu_order(): void {
		$sorted = MenuOrder::sort(
			self::items( 'seooptimierung-link-audit', 'seooptimierung-toolkit-security', 'seooptimierung-bulk-editor', 'seooptimierung-toolkit', 'seooptimierung-toolkit-sitemaps' )
		);

		$this->assertSame(
			array( 'seooptimierung-toolkit', 'seooptimierung-toolkit-sitemaps', 'seooptimierung-toolkit-security', 'seooptimierung-bulk-editor', 'seooptimierung-link-audit' ),
			array_column( $sorted, 2 )
		);
	}

	/**
	 * Entries nobody listed are kept, in their original order, at the end.
	 */
	public function test_unknown_entries_stay_at_the_end(): void {
		$sorted = MenuOrder::sort( self::items( 'third-party-b', 'seooptimierung-roles', 'third-party-a' ) );

		$this->assertSame( array( 'seooptimierung-roles', 'third-party-b', 'third-party-a' ), array_column( $sorted, 2 ) );
	}

	/**
	 * Builds submenu entries the way WordPress stores them.
	 *
	 * @param string ...$slugs Page slugs.
	 * @return array<int,array<int,string>>
	 */
	private static function items( string ...$slugs ): array {
		return array_map( static fn ( string $slug ): array => array( $slug, 'read', $slug ), $slugs );
	}
}
