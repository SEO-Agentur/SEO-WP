<?php
/**
 * Detects other performance plugins.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Support;

/**
 * Two plugins combining, minifying or deferring the same files, or both
 * inlining critical CSS, can break a layout. This only names the other
 * plugin so the site owner can decide; nothing is switched on or off.
 */
final class PerformancePlugins {

	/**
	 * Main plugin file => product name.
	 */
	private const KNOWN = array(
		'wp-rocket/wp-rocket.php'                    => 'WP Rocket',
		'w3-total-cache/w3-total-cache.php'          => 'W3 Total Cache',
		'wp-super-cache/wp-cache.php'                => 'WP Super Cache',
		'litespeed-cache/litespeed-cache.php'        => 'LiteSpeed Cache',
		'autoptimize/autoptimize.php'                => 'Autoptimize',
		'wp-fastest-cache/wpFastestCache.php'        => 'WP Fastest Cache',
		'perfmatters/perfmatters.php'                => 'Perfmatters',
		'wp-optimize/wp-optimize.php'                => 'WP-Optimize',
		'sg-cachepress/sg-cachepress.php'            => 'Speed Optimizer (SiteGround)',
		'hummingbird-performance/wp-hummingbird.php' => 'Hummingbird',
		'breeze/breeze.php'                          => 'Breeze',
		'flying-press/flying-press.php'              => 'FlyingPress',
		'nitropack/main.php'                         => 'NitroPack',
		'wp-asset-clean-up/wpacu.php'                => 'Asset CleanUp',
	);

	/**
	 * Names of the known performance plugins among the active plugin files.
	 *
	 * @param string[] $active_files Active plugin files, e.g. "wp-rocket/wp-rocket.php".
	 * @return string[]
	 */
	public static function detect( array $active_files ): array {
		return array_values( array_intersect_key( self::KNOWN, array_flip( $active_files ) ) );
	}

	/**
	 * The performance plugins active on this site.
	 *
	 * @return string[]
	 */
	public static function active(): array {
		$files = (array) get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$files = array_merge( $files, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		return self::detect( array_map( 'strval', $files ) );
	}

	/**
	 * Prints a warning when another performance plugin is active.
	 */
	public static function render_notice(): void {
		$names = self::active();

		if ( array() === $names ) {
			return;
		}

		printf(
			'<div class="notice notice-warning inline"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: names of active performance plugins. */
					__( 'A performance plugin is also active: %s. Let only one plugin combine, minify and defer files, handle critical CSS and set browser caching; two doing the same can break the layout.', 'cyrus-seo-toolkit' ),
					implode( ', ', $names )
				)
			)
		);
	}
}
