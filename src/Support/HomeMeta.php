<?php
/**
 * Warns when the home page has no title or description of its own.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Support;

use Seooptimierung\Toolkit\Meta\TitleDescription;
use Seooptimierung\Toolkit\Templates\Renderer;
use Seooptimierung\Toolkit\Templates\Values;

/**
 * The home page is the most important page of a site, and an empty meta
 * description there is easy to overlook: nothing on the page shows it.
 */
final class HomeMeta {

	/**
	 * What the home page still lacks.
	 *
	 * @param string $title_template Saved home title template ('' when never set).
	 * @param string $title_override Title entered on the static front page ('' when none).
	 * @param string $description    The description the home page would print now.
	 * @return string[] Any of 'title' and 'description'.
	 */
	public static function missing( string $title_template, string $title_override, string $description ): array {
		$missing = array();

		if ( '' === trim( $title_template ) && '' === trim( $title_override ) ) {
			$missing[] = 'title';
		}

		if ( '' === trim( $description ) ) {
			$missing[] = 'description';
		}

		return $missing;
	}

	/**
	 * Prints the warning on the plugin's General tab.
	 */
	public static function render_notice(): void {
		// Another SEO plugin prints the tags then, from its own settings.
		if ( CoexistenceMode::active() ) {
			return;
		}

		$settings = get_option( 'seo_wp_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$front_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$front    = $front_id > 0 ? get_post( $front_id ) : null;

		if ( null !== $front ) {
			$override    = (string) get_post_meta( $front->ID, TitleDescription::META_TITLE, true );
			$description = ( new TitleDescription() )->resolve_description_for_post( $front );
		} else {
			$separator   = (string) ( $settings['separator'] ?? '-' );
			$override    = '';
			$description = Renderer::render( (string) ( $settings['description_template_home'] ?? '' ), Values::base( $separator ), $separator );
		}

		$missing = self::missing( (string) ( $settings['title_template_home'] ?? '' ), $override, $description );

		if ( array() === $missing ) {
			return;
		}

		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Your home page is not set up yet.', 'cyrus-seo-toolkit' ) . '</strong> ';

		if ( in_array( 'title', $missing, true ) ) {
			echo esc_html__( 'Its title is only the site name.', 'cyrus-seo-toolkit' ) . ' ';
		}
		if ( in_array( 'description', $missing, true ) ) {
			echo esc_html__( 'It has no meta description.', 'cyrus-seo-toolkit' ) . ' ';
		}

		$edit = null !== $front ? (string) get_edit_post_link( $front->ID, 'raw' ) : '';

		if ( '' !== $edit ) {
			printf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Edit the home page', 'cyrus-seo-toolkit' ) );
		} else {
			echo esc_html__( 'Fill in the two home templates below.', 'cyrus-seo-toolkit' );
		}

		echo '</p></div>';
	}
}
