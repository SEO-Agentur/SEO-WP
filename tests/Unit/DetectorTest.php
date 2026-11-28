<?php
/**
 * Tests for detecting which SEO plugins can be imported from.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Import\Detector;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Import\Detector
 */
final class DetectorTest extends TestCase {

	/**
	 * Meta keys the fake database holds, per table.
	 *
	 * @var array<string,string[]>
	 */
	private array $meta = array();

	/**
	 * Previous $wpdb global, restored after each test.
	 *
	 * @var mixed
	 */
	private $previous_wpdb;

	/**
	 * Installs an empty options store and a fake $wpdb.
	 */
	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['seo_wp_test_options']      = array();
		$GLOBALS['seo_wp_test_site_options'] = array();
		$GLOBALS['seo_wp_test_multisite']    = false;

		$this->meta          = array(
			'wp_postmeta' => array(),
			'wp_termmeta' => array(),
		);
		$this->previous_wpdb = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb']     = $this->fake_wpdb();
	}

	/**
	 * Restores the previous $wpdb.
	 */
	protected function tearDown(): void {
		$GLOBALS['wpdb'] = $this->previous_wpdb;
		parent::tearDown();
	}

	/**
	 * An active Rank Math is listed even before it has stored any data.
	 */
	public function test_active_rank_math_without_data_is_listed(): void {
		$GLOBALS['seo_wp_test_options']['active_plugins'] = array( 'seo-by-rank-math/rank-math.php' );

		$this->assertSame( array( 'rank_math' ), ( new Detector() )->detected() );
	}

	/**
	 * Posts with only a Rank Math description (title from the global
	 * template) still count as Rank Math data.
	 */
	public function test_description_only_meta_counts_as_rank_math_data(): void {
		$this->meta['wp_postmeta'][] = 'rank_math_description';

		$this->assertTrue( ( new Detector() )->rank_math_present() );
	}

	/**
	 * Rank Math term meta counts as Rank Math data.
	 */
	public function test_term_meta_counts_as_rank_math_data(): void {
		$this->meta['wp_termmeta'][] = 'rank_math_title';

		$this->assertTrue( ( new Detector() )->rank_math_present() );
	}

	/**
	 * Rank Math's global title settings count as Rank Math data.
	 */
	public function test_global_title_settings_count_as_rank_math_data(): void {
		$GLOBALS['seo_wp_test_options']['rank-math-options-titles'] = array( 'title_separator' => '|' );

		$this->assertTrue( ( new Detector() )->rank_math_present() );
	}

	/**
	 * Unrelated meta is not mistaken for Rank Math data.
	 */
	public function test_nothing_detected_without_plugins_or_data(): void {
		$this->meta['wp_postmeta'][] = '_edit_lock';

		$this->assertSame( array(), ( new Detector() )->detected() );
	}

	/**
	 * A minimal $wpdb stand-in answering "SELECT 1 … meta_key …" and
	 * "SHOW TABLES LIKE" queries from $this->meta.
	 */
	private function fake_wpdb(): object {
		$meta = &$this->meta;

		return new class( $meta ) {
			/** @var string */
			public $prefix = 'wp_';
			/** @var string */
			public $postmeta = 'wp_postmeta';
			/** @var string */
			public $termmeta = 'wp_termmeta';
			/** @var string */
			public $last_error = '';
			/** @var array<string,string[]> */
			private $meta;
			/** @var array<int,mixed> */
			private $args = array();

			/**
			 * @param array<string,string[]> $meta Meta keys per table.
			 */
			public function __construct( array &$meta ) {
				$this->meta = &$meta;
			}

			/**
			 * Remembers the arguments; the query text is kept as is.
			 *
			 * @param string $query Query.
			 * @param mixed  ...$args Arguments.
			 */
			public function prepare( string $query, ...$args ): string {
				$this->args = ( 1 === count( $args ) && is_array( $args[0] ) ) ? $args[0] : $args;
				return $query;
			}

			/**
			 * Answers the detector's queries from the fake meta store.
			 *
			 * @param string $query Query.
			 * @return string|null
			 */
			public function get_var( string $query ) {
				if ( 0 === strpos( $query, 'SHOW TABLES' ) ) {
					return null;
				}
				foreach ( $this->meta as $table => $keys ) {
					if ( false !== strpos( $query, "FROM {$table} " ) ) {
						return array() !== array_intersect( $keys, $this->args ) ? '1' : null;
					}
				}
				return null;
			}
		};
	}
}
