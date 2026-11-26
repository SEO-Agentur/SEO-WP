<?php
/**
 * Admin screen for the recommended setup.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Admin;

use Seooptimierung\Toolkit\Import\PluginRegistry;
use Seooptimierung\Toolkit\Support\CoexistenceMode;
use Seooptimierung\Toolkit\Support\RecommendedSetup;

/**
 * Shows every setting the recommended setup would change, each with a
 * checkbox, and applies only what the user leaves ticked — never on its own,
 * never on activation. The previous values are kept, so one click puts them
 * back.
 */
final class RecommendedSetupPage {

	/**
	 * Submenu page slug.
	 */
	public const PAGE_SLUG = 'seooptimierung-setup';

	/**
	 * Option key holding the plugin's settings array.
	 */
	private const OPTION_KEY = 'seo_wp_settings';

	/**
	 * Capability required to view and use this page.
	 */
	private const CAPABILITY = 'seo_wp_manage_settings';

	/**
	 * Nonce action for applying.
	 */
	private const NONCE_APPLY = 'seo_wp_setup_apply';

	/**
	 * Nonce action for undoing.
	 */
	private const NONCE_UNDO = 'seo_wp_setup_undo';

	/**
	 * Registers the page and its two form handlers.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_seo_wp_setup_apply', array( $this, 'handle_apply' ) );
		add_action( 'admin_post_seo_wp_setup_undo', array( $this, 'handle_undo' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
	}

	/**
	 * Adds the submenu page.
	 */
	public function add_menu(): void {
		add_submenu_page(
			Settings::PAGE_SLUG,
			__( 'Recommended Setup', 'cyrus-seo-toolkit' ),
			__( 'Recommended Setup', 'cyrus-seo-toolkit' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Loads the shared admin stylesheet on this page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function maybe_enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, self::PAGE_SLUG ) ) {
			return;
		}

		wp_enqueue_style( 'seo-wp-admin', plugins_url( 'assets/admin/admin.css', \Seooptimierung\Toolkit\FILE ), array(), \Seooptimierung\Toolkit\VERSION );
	}

	/**
	 * Facts about this site that decide what is ticked in advance.
	 *
	 * @return array<string,bool>
	 */
	private function site(): array {
		$authors = get_users(
			array(
				'has_published_posts' => array( 'post' ),
				'fields'              => 'ID',
				'number'              => 2,
			)
		);

		return array(
			'jetpack'       => defined( 'JETPACK__VERSION' ),
			'single_author' => count( $authors ) <= 1,
		);
	}

	/**
	 * The current settings array.
	 *
	 * @return array<string,mixed>
	 */
	private function settings(): array {
		$settings = get_option( self::OPTION_KEY, array() );

		return is_array( $settings ) ? $settings : array();
	}

	/**
	 * Renders the page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$plan   = RecommendedSetup::plan( $this->settings(), $this->site() );
		$backup = get_option( RecommendedSetup::BACKUP_OPTION, array() );
		$backup = is_array( $backup ) ? $backup : array();

		echo '<div class="wrap seo-wp-setup">';
		echo '<h1>' . esc_html__( 'Recommended Setup', 'cyrus-seo-toolkit' ) . '</h1>';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only banners after a redirect.
		if ( isset( $_GET['applied'] ) ) {
			$count = (int) $_GET['applied'];
			/* translators: %d: number of settings changed. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( _n( '%d setting changed.', '%d settings changed.', $count, 'cyrus-seo-toolkit' ), $count ) ) . '</p></div>';
		}
		if ( isset( $_GET['undone'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'The previous values are back.', 'cyrus-seo-toolkit' ) . '</p></div>';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$this->render_other_seo_plugins_warning();

		echo '<p>' . esc_html__( 'These are settings that are safe on practically every site. Nothing changes until you click the button; untick anything you don\'t want. The previous values are kept, so you can undo the change with one click.', 'cyrus-seo-toolkit' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'Not on this list on purpose, because they can break a layout, a function or the reachability of a site: combining, minifying or deferring files, critical CSS, HSTS, Content-Security-Policy, rules written to .htaccess, indexing pings, blocking crawlers, restricting the REST API and switching comments off. Set those yourself once you have checked them on your site.', 'cyrus-seo-toolkit' ) . '</p>';

		if ( array() === $plan['changes'] ) {
			echo '<p><strong>' . esc_html__( 'Everything on the list is already set as recommended.', 'cyrus-seo-toolkit' ) . '</strong></p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="seo_wp_setup_apply" />';
			wp_nonce_field( self::NONCE_APPLY );
			$this->render_table( $plan['changes'], true );
			submit_button( __( 'Apply ticked settings', 'cyrus-seo-toolkit' ) );
			echo '</form>';
		}

		if ( array() !== $backup ) {
			echo '<h2>' . esc_html__( 'Undo', 'cyrus-seo-toolkit' ) . '</h2>';
			/* translators: %d: number of settings. */
			echo '<p>' . esc_html( sprintf( _n( 'The last run changed %d setting. Undo puts back its previous value; settings you changed yourself since then stay as they are.', 'The last run changed %d settings. Undo puts back their previous values; settings you changed yourself since then stay as they are.', count( $backup ), 'cyrus-seo-toolkit' ), count( $backup ) ) ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="seo_wp_setup_undo" />';
			wp_nonce_field( self::NONCE_UNDO );
			submit_button( __( 'Undo the last run', 'cyrus-seo-toolkit' ), 'secondary' );
			echo '</form>';
		}

		if ( array() !== $plan['done'] ) {
			echo '<h2>' . esc_html__( 'Already set as recommended', 'cyrus-seo-toolkit' ) . '</h2>';
			$this->render_table( $plan['done'], false );
		}

		echo '</div>';
	}

	/**
	 * Warns when another SEO plugin is active, since its output would
	 * duplicate this plugin's.
	 */
	private function render_other_seo_plugins_warning(): void {
		$active = array();
		foreach ( array( 'yoast', 'rank_math', 'aioseo' ) as $source ) {
			if ( '' !== PluginRegistry::active_plugin_file( $source ) ) {
				$active[] = PluginRegistry::label( $source );
			}
		}

		if ( array() !== $active && CoexistenceMode::active() ) {
			return;
		}

		if ( array() === $active ) {
			return;
		}

		printf(
			'<div class="notice notice-warning inline"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: names of active SEO plugins. */
					__( 'Also active: %s. Both plugins would print titles, meta tags and schema. Import its data with the Import Wizard and deactivate it, or switch on Coexistence Mode (Settings > General) before relying on this plugin\'s output.', 'cyrus-seo-toolkit' ),
					implode( ', ', $active )
				)
			)
		);
	}

	/**
	 * Renders the list of items, grouped, with or without checkboxes.
	 *
	 * @param array<int,array<string,mixed>> $items    Catalogue items.
	 * @param bool                           $editable Show checkboxes.
	 */
	private function render_table( array $items, bool $editable ): void {
		echo '<table class="widefat striped seo-wp-setup-table"><tbody>';

		$group = '';
		foreach ( $items as $item ) {
			if ( $item['group'] !== $group ) {
				$group = (string) $item['group'];
				printf( '<tr><th colspan="2"><strong>%s</strong></th></tr>', esc_html( $group ) );
			}

			$id = 'seo_wp_setup_' . $item['key'];
			echo '<tr><td style="width:2.5em;">';
			if ( $editable ) {
				printf(
					'<input type="checkbox" id="%1$s" name="selected[]" value="%2$s" %3$s />',
					esc_attr( $id ),
					esc_attr( (string) $item['key'] ),
					checked( (bool) $item['preselect'], true, false )
				);
			} else {
				echo '<span aria-hidden="true">&#10003;</span>';
			}
			printf(
				'</td><td><label for="%1$s">%2$s</label><br /><span class="description">%3$s</span></td></tr>',
				esc_attr( $id ),
				esc_html( (string) $item['label'] ),
				esc_html( (string) $item['reason'] )
			);
		}

		echo '</tbody></table>';
	}

	/**
	 * Applies the ticked settings and keeps their previous values.
	 */
	public function handle_apply(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cyrus-seo-toolkit' ) );
		}

		check_admin_referer( self::NONCE_APPLY );

		$selected = isset( $_POST['selected'] ) && is_array( $_POST['selected'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['selected'] ) )
			: array();

		$result = RecommendedSetup::apply( $this->settings(), $this->site(), $selected );

		if ( array() !== $result['backup'] ) {
			update_option( self::OPTION_KEY, $result['settings'], 'yes' );
			update_option( RecommendedSetup::BACKUP_OPTION, $result['backup'], false );
			// llms.txt and the sitemaps are rewrite routes: rebuild the rules
			// on the next request.
			delete_option( 'seo_wp_rewrite_version' );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::PAGE_SLUG,
					'applied' => count( $result['backup'] ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Puts back the values the last run replaced.
	 */
	public function handle_undo(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'cyrus-seo-toolkit' ) );
		}

		check_admin_referer( self::NONCE_UNDO );

		$backup = get_option( RecommendedSetup::BACKUP_OPTION, array() );
		if ( is_array( $backup ) && array() !== $backup ) {
			update_option( self::OPTION_KEY, RecommendedSetup::undo( $this->settings(), $backup ), 'yes' );
			delete_option( 'seo_wp_rewrite_version' );
		}
		delete_option( RecommendedSetup::BACKUP_OPTION );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::PAGE_SLUG,
					'undone' => 1,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
