<?php
/**
 * Internal links that point at an address which redirects.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Crawl;

/**
 * A link to an address that is redirected inside the site costs a visitor
 * an extra request and makes crawlers follow a hop. This finds the stored
 * links of that kind and points them straight at the final address.
 *
 * Only permanent (301) rules that are active, exact (no pattern) and end on
 * this site qualify: a temporary redirect is meant to be undone later, so
 * the links to it stay. A chain of redirects is followed to its end; a rule
 * that ends on a "gone" status or loops is left alone.
 */
final class RedirectedLinks {

	/**
	 * Most hops followed when resolving a chain of redirects.
	 */
	private const MAX_HOPS = 10;

	/**
	 * Old address => final address for every rule whose links can be
	 * updated. Both are absolute, with a trailing slash on the old one so
	 * that only that exact address is matched.
	 *
	 * @param array<int,array<string,mixed>> $rules Stored rules (Redirects::all()).
	 * @param string                         $home  The site's home URL.
	 * @param bool                           $slash Whether the site's addresses end in a slash.
	 * @return array<string,string>
	 */
	public static function pairs( array $rules, string $home, bool $slash = true ): array {
		$host = (string) parse_url( $home, PHP_URL_HOST ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- pure string parsing.
		if ( '' === $host ) {
			return array();
		}

		$by_source = array();
		foreach ( $rules as $rule ) {
			if ( empty( $rule['active'] ) || ! empty( $rule['is_regex'] ) ) {
				continue;
			}
			$source = self::path( (string) ( $rule['source'] ?? '' ) );
			if ( '/' !== $source ) {
				$by_source[ $source ] = $rule;
			}
		}

		$base  = 'https://' . $host;
		$pairs = array();

		foreach ( $by_source as $source => $rule ) {
			if ( 301 !== (int) ( $rule['type'] ?? 0 ) ) {
				continue;
			}

			$final = self::final_target( $source, $by_source, $host, $slash );
			if ( '' === $final ) {
				continue;
			}

			$final_path = self::path( $final );
			// A target below its own source would be rewritten twice over.
			if ( $final_path === $source || 0 === strpos( $final_path . '/', $source . '/' ) ) {
				continue;
			}

			$pairs[ $base . $source . '/' ] = $final;
		}

		return $pairs;
	}

	/**
	 * Follows a rule to the address it finally ends on.
	 *
	 * @param string                            $source    Normalised source path of the first rule.
	 * @param array<string,array<string,mixed>> $by_source Active exact rules by normalised source.
	 * @param string                            $host      The site's host.
	 * @param bool                              $slash     Whether the site's addresses end in a slash.
	 * @return string Absolute address in the site's slash form, or '' when the rule does not qualify.
	 */
	private static function final_target( string $source, array $by_source, string $host, bool $slash ): string {
		$seen = array( $source => true );
		$rule = $by_source[ $source ];

		for ( $hop = 0; $hop < self::MAX_HOPS; $hop++ ) {
			$target = trim( (string) ( $rule['target'] ?? '' ) );
			if ( '' === $target ) {
				return '';
			}

			$parts = parse_url( $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- pure string parsing.
			if ( ! is_array( $parts ) ) {
				return '';
			}

			$target_host = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : $host;
			if ( strtolower( $host ) !== $target_host || '' === (string) ( $parts['path'] ?? '' ) ) {
				return '';
			}

			$path = self::path( $target );
			if ( isset( $seen[ $path ] ) ) {
				return '';
			}
			$seen[ $path ] = true;

			if ( ! isset( $by_source[ $path ] ) ) {
				$tail = '';
				if ( isset( $parts['query'] ) && '' !== $parts['query'] ) {
					$tail .= '?' . $parts['query'];
				}
				if ( isset( $parts['fragment'] ) && '' !== $parts['fragment'] ) {
					$tail .= '#' . $parts['fragment'];
				}

				return 'https://' . $host . self::conform( $path, $slash ) . $tail;
			}

			$rule = $by_source[ $path ];
			if ( (int) ( $rule['type'] ?? 0 ) >= 400 ) {
				return '';
			}
		}

		return '';
	}

	/**
	 * The old address in both slash forms, so a link without the slash is
	 * found as well as one with it.
	 *
	 * @param array<string,string> $pairs Old address (with slash) => final address.
	 * @return array<string,string>
	 */
	public static function with_variants( array $pairs ): array {
		foreach ( $pairs as $old => $new ) {
			$pairs[ rtrim( $old, '/' ) ] = $new;
		}

		return $pairs;
	}

	/**
	 * A path in the site's slash form. Anything that looks like a file
	 * (a dot in the last segment) is left as it is.
	 *
	 * @param string $path  Path starting with a slash.
	 * @param bool   $slash Whether addresses end in a slash.
	 */
	private static function conform( string $path, bool $slash ): string {
		$trimmed = rtrim( $path, '/' );
		if ( '' === $trimmed ) {
			return '/';
		}

		$last = substr( $trimmed, (int) strrpos( $trimmed, '/' ) );
		if ( false !== strpos( $last, '.' ) ) {
			return $path;
		}

		return $slash ? $trimmed . '/' : $trimmed;
	}

	/**
	 * Whether this site's addresses end in a slash: the Server tab's
	 * setting when it is on, otherwise the permalink structure.
	 */
	public static function uses_trailing_slash(): bool {
		$settings = get_option( 'seo_wp_settings', array() );
		$mode     = is_array( $settings ) && isset( $settings['trailing_slash'] ) ? (string) $settings['trailing_slash'] : 'off';

		if ( 'add' === $mode ) {
			return true;
		}
		if ( 'remove' === $mode ) {
			return false;
		}

		return '/' === substr( (string) get_option( 'permalink_structure', '' ), -1 );
	}

	/**
	 * One address in the site's slash form, or unchanged when it is not an
	 * address of this site, looks like a file, or $resolves says that no
	 * page lives there. Pure apart from the callback.
	 *
	 * @param string   $url      Link target.
	 * @param string   $host     The site's host.
	 * @param bool     $slash    Whether addresses end in a slash.
	 * @param callable $resolves Receives a path, returns whether a page or term is served there.
	 */
	public static function fix_url( string $url, string $host, bool $slash, callable $resolves ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return $url;
		}

		$tail = '';
		$core = $url;
		if ( 1 === preg_match( '/^([^?#]*)([?#].*)$/s', $url, $split ) ) {
			$core = $split[1];
			$tail = $split[2];
		}

		$prefix = '';
		if ( 1 === preg_match( '~^((?:https?:)?//)([^/]+)(/.*)?$~i', $core, $m ) ) {
			if ( strtolower( $m[2] ) !== strtolower( $host ) || ! isset( $m[3] ) ) {
				return $url;
			}
			$prefix = $m[1] . $m[2];
			$path   = $m[3];
		} elseif ( 0 === strpos( $core, '/' ) && 0 !== strpos( $core, '//' ) ) {
			$path = $core;
		} else {
			return $url;
		}

		$fixed = self::conform( $path, $slash );
		if ( $fixed === $path || '/' === $fixed || false !== strpos( $path, '//' ) || 0 === strpos( $path, '/wp-' ) ) {
			return $url;
		}

		return $resolves( $fixed ) ? $prefix . $fixed . $tail : $url;
	}

	/**
	 * Every link in a block of HTML in the site's slash form.
	 *
	 * @param string   $html      Markup.
	 * @param string   $host      The site's host.
	 * @param bool     $slash     Whether addresses end in a slash.
	 * @param callable $resolves  See fix_url().
	 */
	public static function fix_html( string $html, string $host, bool $slash, callable $resolves ): string {
		$out = preg_replace_callback(
			'/(\bhref\s*=\s*)(["\'])(.*?)\2/is',
			static function ( array $found ) use ( $host, $slash, $resolves ): string {
				return $found[1] . $found[2] . self::fix_url( $found[3], $host, $slash, $resolves ) . $found[2];
			},
			$html
		);

		return null === $out ? $html : $out;
	}

	/**
	 * Whether a page, post or term archive is served at this path, so that
	 * WordPress would redirect the other slash form to it.
	 *
	 * @param string $path Path starting with a slash.
	 */
	public static function resolves( string $path ): bool {
		static $cache = array();
		if ( isset( $cache[ $path ] ) ) {
			return $cache[ $path ];
		}

		$home = wp_parse_url( home_url( '/' ) );
		$full = ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $path;

		$found = url_to_postid( $full ) > 0 || self::term_at( $path, trim( (string) ( $home['path'] ?? '' ), '/' ) );

		$cache[ $path ] = $found;

		return $found;
	}

	/**
	 * Whether the rewrite rules send a path to an existing term.
	 *
	 * @param string $path      Path starting with a slash.
	 * @param string $home_path The site's own path prefix without slashes ('' for a root install).
	 */
	private static function term_at( string $path, string $home_path ): bool {
		global $wp_rewrite;

		if ( ! $wp_rewrite instanceof \WP_Rewrite || ! class_exists( '\WP_MatchesMapRegex' ) ) {
			return false;
		}

		$rules = $wp_rewrite->wp_rewrite_rules();
		if ( ! is_array( $rules ) ) {
			return false;
		}

		$request = trim( $path, '/' );
		if ( '' !== $home_path && 0 === strpos( $request, $home_path ) ) {
			$request = trim( substr( $request, strlen( $home_path ) ), '/' );
		}

		foreach ( $rules as $match => $query ) {
			if ( 1 !== preg_match( "#^$match#", $request, $matches ) ) {
				continue;
			}

			$query = (string) preg_replace( '!^.+\?!', '', (string) $query );
			parse_str( addslashes( \WP_MatchesMapRegex::apply( $query, $matches ) ), $vars );

			foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $taxonomy ) {
				$var = (string) $taxonomy->query_var;
				if ( '' === $var || empty( $vars[ $var ] ) || ! is_string( $vars[ $var ] ) ) {
					continue;
				}

				$slug = basename( $vars[ $var ] );

				return '' !== $slug && false !== get_term_by( 'slug', $slug, $taxonomy->name );
			}

			return false;
		}

		return false;
	}

	/**
	 * Finds, and optionally fixes, links whose slash differs from the
	 * site's form. Looks at posts in batches and stops after a time or
	 * count limit.
	 *
	 * @param bool $apply Write the fixes instead of only counting.
	 * @return array{items:int,truncated:bool} Posts and menu items affected, and whether the limit cut the look short.
	 */
	public static function scan_slashes( bool $apply ): array {
		global $wpdb;

		$slash    = self::uses_trailing_slash();
		$host     = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$resolves = array( self::class, 'resolves' );
		$deadline = microtime( true ) + 15;
		$last_id  = 0;
		$seen     = 0;
		$items    = 0;
		$cut      = false;
		$full     = false;

		do {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- an admin-triggered pass over stored content; core has no API for it.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ID, post_content FROM {$wpdb->posts} WHERE ID > %d AND post_content LIKE %s AND post_status NOT IN ('auto-draft','trash','inherit') AND post_type NOT IN ('revision','nav_menu_item','customize_changeset','oembed_cache') ORDER BY ID ASC LIMIT 200",
					$last_id,
					'%href=%'
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery

			foreach ( (array) $rows as $row ) {
				$last_id = (int) $row->ID;
				++$seen;

				$content = self::fix_html( (string) $row->post_content, $host, $slash, $resolves );
				if ( $content === $row->post_content ) {
					continue;
				}

				++$items;
				if ( $apply ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see above.
					$wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $last_id ) );
					clean_post_cache( $last_id );
				}
			}

			$full = 200 === count( (array) $rows );
			if ( $full && ( $seen >= 5000 || microtime( true ) > $deadline ) ) {
				$cut = true;
				break;
			}
		} while ( $full );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see above.
		$menu = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_url' LIMIT %d", SlugRedirects::MAX_POSTS ) );
		foreach ( (array) $menu as $item ) {
			$url = self::fix_url( (string) $item->meta_value, $host, $slash, $resolves );
			if ( $url === $item->meta_value ) {
				continue;
			}

			++$items;
			if ( $apply ) {
				update_post_meta( (int) $item->post_id, '_menu_item_url', $url );
			}
		}

		return array(
			'items'     => $items,
			'truncated' => $cut,
		);
	}

	/**
	 * Normalised path without surrounding slashes, with one leading slash.
	 *
	 * @param string $url Path or address.
	 */
	private static function path( string $url ): string {
		$path = (string) parse_url( $url, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- pure string parsing.

		return '/' . trim( $path, '/' );
	}

	/**
	 * How many posts and menu items link to each address in $pairs.
	 *
	 * @param array<string,string> $pairs Old address => final address.
	 * @return array<string,int> Old address => number of posts and menu items that contain a link to it.
	 */
	public static function count( array $pairs ): array {
		global $wpdb;

		$home   = home_url( '/' );
		$counts = array();

		foreach ( $pairs as $old => $new ) {
			$path = (string) wp_parse_url( $old, PHP_URL_PATH );
			$like = '%' . $wpdb->esc_like( $path ) . '%';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- an admin-triggered check of stored content; core has no API for a bulk content search.
			$rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT post_content FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_status NOT IN ('auto-draft','trash','inherit') AND post_type NOT IN ('revision','nav_menu_item','customize_changeset','oembed_cache') LIMIT %d",
					$like,
					SlugRedirects::MAX_POSTS
				)
			);
			$urls = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_url' AND meta_value LIKE %s LIMIT %d",
					$like,
					SlugRedirects::MAX_POSTS
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery

			$n = 0;
			foreach ( array_merge( (array) $rows, (array) $urls ) as $text ) {
				if ( SlugRedirects::replace_links( (string) $text, self::with_variants( array( $old => $new ) ), $home, true ) !== (string) $text ) {
					++$n;
				}
			}

			if ( $n > 0 ) {
				$counts[ $old ] = $n;
			}
		}

		return $counts;
	}
}
