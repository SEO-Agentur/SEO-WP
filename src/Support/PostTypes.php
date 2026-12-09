<?php
/**
 * Content types that hold business records rather than pages to be found.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Support;

use Seooptimierung\Toolkit\Meta\Robots;
use Seooptimierung\Toolkit\Sitemaps\Inclusion;

/**
 * Some plugins register invoices, quotes or orders as public post types.
 * Those start switched off everywhere search engines or AI tools would
 * learn their addresses: sitemaps, llms.txt and IndexNow.
 */
final class PostTypes {

	/**
	 * A post type name ending in one of these words holds business records.
	 */
	private const PRIVATE_PATTERN = '/(^|[_-])(invoice|quote|order|receipt|payment|subscription|coupon|discount|booking|refund|transaction)s?$/';

	/**
	 * Whether a post type starts switched off.
	 *
	 * @param string $post_type Post type name.
	 */
	public static function is_private( string $post_type ): bool {
		/**
		 * Filters whether a post type holds private records.
		 *
		 * @param bool   $private   Guess based on the name.
		 * @param string $post_type Post type name.
		 */
		return (bool) apply_filters(
			'seooptimierung/post_type_is_private', // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- same naming as the plugin's other hooks.
			1 === preg_match( self::PRIVATE_PATTERN, $post_type ),
			$post_type
		);
	}

	/**
	 * Whether addresses of this type may be announced: always for normal
	 * types (their own switches still apply), never for types set to noindex, and for private types only
	 * once the site owner has switched their sitemap on.
	 *
	 * @param string $post_type Post type name.
	 */
	public static function may_announce( string $post_type ): bool {
		if ( Robots::post_type_noindex( $post_type ) ) {
			return false;
		}

		return ! self::is_private( $post_type ) || Inclusion::post_type( $post_type );
	}
}
