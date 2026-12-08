<?php
/**
 * Collects the values behind the title/description placeholders.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Templates;

use Seooptimierung\Toolkit\Admin\Metabox;
use WP_Post;
use WP_Term;

/**
 * One value for every placeholder Tokens knows, so that none is ever
 * printed as text. Values that do not apply to a page stay empty.
 */
final class Values {

	/**
	 * Post meta key holding the primary category's term ID.
	 */
	public const META_PRIMARY_CATEGORY = '_seo_wp_primary_category';

	/**
	 * Values that are the same for every page.
	 *
	 * @param string $separator Configured separator.
	 * @return array<string,string>
	 */
	public static function base( string $separator ): array {
		return array(
			'sitename'         => (string) get_bloginfo( 'name' ),
			'sitedesc'         => (string) get_bloginfo( 'description' ),
			'sep'              => $separator,
			'title'            => '',
			'excerpt'          => '',
			'category'         => '',
			'primary_category' => '',
			'categories'       => '',
			'tags'             => '',
			'term_description' => '',
			'focuskw'          => '',
			'author'           => '',
			'pt_single'        => '',
			'pt_plural'        => '',
			'date'             => '',
			'modified'         => '',
			'page'             => '',
			// Always today's year, month and day (an evergreen
			// "{title} {year}" pattern); {date} is the publish date.
			'year'             => (string) wp_date( 'Y' ),
			'month'            => (string) wp_date( 'F' ),
			'day'              => (string) wp_date( 'j' ),
			'currentdate'      => (string) wp_date( (string) get_option( 'date_format', 'Y-m-d' ) ),
		);
	}

	/**
	 * Values taken from one post or page.
	 *
	 * @param WP_Post $post Post.
	 * @return array<string,string>
	 */
	public static function for_post( WP_Post $post ): array {
		$type    = get_post_type_object( $post->post_type );
		$primary = self::primary_category( $post );

		return array(
			'title'            => (string) get_the_title( $post ),
			'excerpt'          => wp_strip_all_tags( (string) get_the_excerpt( $post ) ),
			'date'             => (string) get_the_date( '', $post ),
			'modified'         => (string) get_the_modified_date( '', $post ),
			'category'         => $primary,
			'primary_category' => $primary,
			'categories'       => self::term_names( $post, 'category' ),
			'tags'             => self::term_names( $post, 'post_tag' ),
			'focuskw'          => self::focus_keyword( $post->ID ),
			'author'           => (string) get_the_author_meta( 'display_name', (int) $post->post_author ),
			'pt_single'        => $type ? (string) $type->labels->singular_name : '',
			'pt_plural'        => $type ? (string) $type->labels->name : '',
		);
	}

	/**
	 * Values taken from one category, tag or other term.
	 *
	 * @param WP_Term $term Term.
	 * @return array<string,string>
	 */
	public static function for_term( WP_Term $term ): array {
		return array(
			'title'            => $term->name,
			'category'         => $term->name,
			'primary_category' => $term->name,
			'term_description' => trim( wp_strip_all_tags( (string) $term->description ) ),
		);
	}

	/**
	 * The first of a comma separated keyword list.
	 *
	 * @param string $keywords Stored keyword list.
	 */
	public static function first_keyword( string $keywords ): string {
		return trim( explode( ',', $keywords )[0] );
	}

	/**
	 * This plugin's focus keyword, else the one Rank Math or Yoast stored.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function focus_keyword( int $post_id ): string {
		foreach ( array( Metabox::META_FOCUS_KEYWORD, 'rank_math_focus_keyword', '_yoast_wpseo_focuskw' ) as $key ) {
			$value = self::first_keyword( (string) get_post_meta( $post_id, $key, true ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * The chosen primary category, else the first assigned one.
	 *
	 * @param WP_Post $post Post.
	 */
	private static function primary_category( WP_Post $post ): string {
		foreach ( array( self::META_PRIMARY_CATEGORY, 'rank_math_primary_category', '_yoast_wpseo_primary_category' ) as $key ) {
			$term_id = (int) get_post_meta( $post->ID, $key, true );
			if ( $term_id > 0 ) {
				$term = get_term( $term_id );
				if ( $term instanceof WP_Term ) {
					return $term->name;
				}
			}
		}

		$taxonomies = array( 'category' );
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
			if ( $taxonomy->public && $taxonomy->hierarchical ) {
				$taxonomies[] = $taxonomy->name;
			}
		}

		foreach ( array_unique( $taxonomies ) as $taxonomy ) {
			$terms = get_the_terms( $post, $taxonomy );
			if ( is_array( $terms ) && array() !== $terms ) {
				return (string) reset( $terms )->name;
			}
		}

		return '';
	}

	/**
	 * Comma separated term names of one taxonomy.
	 *
	 * @param WP_Post $post     Post.
	 * @param string  $taxonomy Taxonomy.
	 */
	private static function term_names( WP_Post $post, string $taxonomy ): string {
		$terms = get_the_terms( $post, $taxonomy );

		return is_array( $terms ) ? implode( ', ', array_map( static fn ( $term ): string => (string) $term->name, $terms ) ) : '';
	}
}
