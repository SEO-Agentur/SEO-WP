<?php
/**
 * Puts the plugin's submenu entries into a fixed, logical order.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Admin;

/**
 * Each screen registers its own submenu entry, so the menu order used to
 * follow the order in which the classes happened to be loaded. This sorts
 * the finished menu once: Settings, then the entries that open a settings
 * tab (in the same order as the tabs), then the tools grouped by task.
 */
final class MenuOrder {

	/**
	 * Submenu slugs in display order.
	 *
	 * @var string[]
	 */
	private const ORDER = array(
		// Settings and its tab shortcuts, in tab order.
		'seooptimierung-toolkit',
		'seooptimierung-toolkit-sitemaps',
		'seooptimierung-toolkit-verification',
		'seooptimierung-toolkit-cleanup',
		'seooptimierung-toolkit-security',
		// Content.
		'seooptimierung-bulk-editor',
		'seooptimierung-image-seo',
		'seooptimierung-freshness',
		'seooptimierung-duplicates',
		'seooptimierung-link-audit',
		// Addresses.
		'seooptimierung-redirects',
		'seooptimierung-404-monitor',
		// Search engines and speed.
		'seooptimierung-instant-indexing',
		'seooptimierung-google-indexing',
		'seooptimierung-critical-css',
		// Administration.
		'seooptimierung-import',
		'seooptimierung-roles',
		'seooptimierung-diagnostics',
	);

	/**
	 * Sorts after every screen has registered its entry.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'apply' ), 998 );
	}

	/**
	 * Reorders this plugin's part of the admin menu.
	 */
	public function apply(): void {
		global $submenu;

		if ( empty( $submenu[ Settings::PAGE_SLUG ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress offers no function to reorder a submenu; only this plugin's own entries are touched.
		$submenu[ Settings::PAGE_SLUG ] = self::sort( $submenu[ Settings::PAGE_SLUG ] );
	}

	/**
	 * Sorts submenu entries (index 2 holds the slug). Entries with an
	 * unknown slug keep their relative order at the end.
	 *
	 * @param array<int,array<int,string>> $items Submenu entries.
	 * @return array<int,array<int,string>>
	 */
	public static function sort( array $items ): array {
		$position = array_flip( self::ORDER );
		$items    = array_values( $items );
		$keys     = array_keys( $items );

		usort(
			$keys,
			static function ( int $a, int $b ) use ( $items, $position ): int {
				$rank_a = $position[ $items[ $a ][2] ?? '' ] ?? count( $position );
				$rank_b = $position[ $items[ $b ][2] ?? '' ] ?? count( $position );

				return array( $rank_a, $a ) <=> array( $rank_b, $b );
			}
		);

		return array_map( static fn ( int $key ): array => $items[ $key ], $keys );
	}
}
