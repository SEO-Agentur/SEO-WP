<?php
/**
 * Robots meta directive overrides.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Meta;

use WP_Post;
use WP_Term;

/**
 * Adds noindex/nofollow/noarchive/nosnippet/noimageindex directives on top
 * of WordPress core's wp_robots output. Never touches max-image-preview
 * (core sets that itself since WP 5.7) or search/404 (core already
 * noindexes those).
 */
final class Robots {

	/**
	 * Post/term meta key for the noindex override ('1', '0' or unset).
	 */
	public const META_NOINDEX = '_seo_wp_robots_noindex';

	/**
	 * Post/term meta key for the nofollow override ('1', '0' or unset).
	 */
	public const META_NOFOLLOW = '_seo_wp_robots_nofollow';

	/**
	 * Post/term meta key for extra directives (array of directive names).
	 */
	public const META_ADVANCED = '_seo_wp_robots_advanced';

	/**
	 * User meta key for a per-author "noindex this author's archive"
	 * override ('1' or unset).
	 */
	public const META_AUTHOR_NOINDEX = '_seo_wp_author_noindex';

	/**
	 * Option key holding the plugin's settings array.
	 */
	private const OPTION_KEY = 'seo_wp_settings';

	/**
	 * Advanced directives this plugin is allowed to add.
	 *
	 * @var string[]
	 */
	private const ADVANCED_DIRECTIVES = array( 'noarchive', 'nosnippet', 'noimageindex' );

	/**
	 * Settings key of a post type's noindex switch.
	 *
	 * @param string $post_type Post type slug.
	 */
	public static function post_type_key( string $post_type ): string {
		return 'noindex_pt_' . $post_type;
	}

	/**
	 * Settings key of a taxonomy's noindex switch.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public static function taxonomy_key( string $taxonomy ): string {
		return 'noindex_tax_' . $taxonomy;
	}

	/**
	 * Whether a whole post type is set to noindex.
	 *
	 * @param string $post_type Post type slug.
	 */
	public static function post_type_noindex( string $post_type ): bool {
		$settings = get_option( self::OPTION_KEY, array() );

		return ! empty( $settings[ self::post_type_key( $post_type ) ] );
	}

	/**
	 * Whether a whole taxonomy is set to noindex.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 */
	public static function taxonomy_noindex( string $taxonomy ): bool {
		$settings = get_option( self::OPTION_KEY, array() );

		return ! empty( $settings[ self::taxonomy_key( $taxonomy ) ] );
	}

	/**
	 * Whether a post is kept out of search results: its own choice wins,
	 * otherwise its post type's. The static front page never inherits the
	 * type's switch, so "noindex all pages" cannot hide the whole site's
	 * entrance by accident.
	 *
	 * @param WP_Post $post Post to check.
	 */
	public static function post_is_noindex( WP_Post $post ): bool {
		$own = (string) get_post_meta( $post->ID, self::META_NOINDEX, true );

		if ( '' !== $own ) {
			return '1' === $own;
		}

		if ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
			return false;
		}

		return self::post_type_noindex( (string) $post->post_type );
	}

	/**
	 * Registers the wp_robots filter.
	 */
	public function register(): void {
		add_filter( 'wp_robots', array( $this, 'filter_robots' ) );
	}

	/**
	 * Merges this plugin's directive overrides into core's robots array.
	 *
	 * @param array<string,bool> $robots Directives collected so far by WordPress core.
	 * @return array<string,bool>
	 */
	public function filter_robots( array $robots ): array {
		$overrides = $this->overrides();

		if ( array() === $overrides ) {
			return $robots;
		}

		if ( '1' === $overrides['noindex'] ) {
			$robots['noindex'] = true;
		} elseif ( '0' === $overrides['noindex'] ) {
			unset( $robots['noindex'] );
		}

		if ( '1' === $overrides['nofollow'] ) {
			$robots['nofollow'] = true;
		} elseif ( '0' === $overrides['nofollow'] ) {
			unset( $robots['nofollow'] );
		}

		foreach ( self::ADVANCED_DIRECTIVES as $directive ) {
			if ( in_array( $directive, $overrides['advanced'], true ) ) {
				$robots[ $directive ] = true;
			}
		}

		return $robots;
	}

	/**
	 * Reads the robots overrides for the current object, if any. Never
	 * returns overrides for search/404, which core already handles.
	 *
	 * @return array{noindex: string, nofollow: string, advanced: string[]}|array{}
	 */
	private function overrides(): array {
		if ( is_search() || is_404() ) {
			return array();
		}

		if ( is_attachment() ) {
			return $this->attachment_overrides();
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof WP_Post ) {
				return array();
			}

			return array(
				'noindex'  => self::post_is_noindex( $post ) ? '1' : (string) get_post_meta( $post->ID, self::META_NOINDEX, true ),
				'nofollow' => (string) get_post_meta( $post->ID, self::META_NOFOLLOW, true ),
				'advanced' => (array) get_post_meta( $post->ID, self::META_ADVANCED, true ),
			);
		}

		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? (string) reset( $post_type ) : (string) $post_type;

			return array(
				'noindex'  => self::post_type_noindex( $post_type ) ? '1' : '',
				'nofollow' => '',
				'advanced' => array(),
			);
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( ! $term instanceof WP_Term ) {
				return array();
			}

			$noindex = (string) get_term_meta( $term->term_id, self::META_NOINDEX, true );
			if ( '' === $noindex && self::taxonomy_noindex( (string) $term->taxonomy ) ) {
				$noindex = '1';
			}

			return array(
				'noindex'  => $noindex,
				'nofollow' => (string) get_term_meta( $term->term_id, self::META_NOFOLLOW, true ),
				'advanced' => (array) get_term_meta( $term->term_id, self::META_ADVANCED, true ),
			);
		}

		if ( is_author() ) {
			$author_id = (int) get_query_var( 'author' );
			if ( $author_id <= 0 ) {
				return array();
			}

			return array(
				'noindex'  => '1' === (string) get_user_meta( $author_id, self::META_AUTHOR_NOINDEX, true ) ? '1' : '',
				'nofollow' => '',
				'advanced' => array(),
			);
		}

		return array();
	}

	/**
	 * Robots overrides for an attachment page: a per-object override
	 * always wins, otherwise the "attachment_handling" setting applies a
	 * blanket noindex when set to noindex mode (redirect mode never
	 * reaches this — Crawl\SpecialArchives redirects away before wp_head
	 * runs; off mode leaves attachments alone, like core).
	 */
	private function attachment_overrides(): array {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return array();
		}

		$manual_noindex = (string) get_post_meta( $post->ID, self::META_NOINDEX, true );

		if ( '' === $manual_noindex ) {
			$settings       = get_option( self::OPTION_KEY, array() );
			$handling       = isset( $settings['attachment_handling'] ) ? (string) $settings['attachment_handling'] : 'redirect';
			$manual_noindex = 'noindex' === $handling ? '1' : '';
		}

		return array(
			'noindex'  => $manual_noindex,
			'nofollow' => (string) get_post_meta( $post->ID, self::META_NOFOLLOW, true ),
			'advanced' => (array) get_post_meta( $post->ID, self::META_ADVANCED, true ),
		);
	}
}
