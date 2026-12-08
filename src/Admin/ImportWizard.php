<?php
/**
 * Guided import wizard UI.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Admin;

use Seooptimierung\Toolkit\Import\Batch;
use Seooptimierung\Toolkit\Import\Detector;
use Seooptimierung\Toolkit\Import\PluginRegistry;
use Seooptimierung\Toolkit\Support\Ajax;
use Seooptimierung\Toolkit\Support\CoexistenceMode;

/**
 * Walks the site owner through detecting, dry-running and running the
 * import batches (posts, then terms, then author settings for Yoast/Rank
 * Math) via admin-ajax, one small page at a time so large sites never
 * time out.
 */
final class ImportWizard {

	/**
	 * Submenu page slug.
	 */
	private const PAGE_SLUG = 'seooptimierung-import';

	/**
	 * Capability required to run an import.
	 */
	private const CAPABILITY = 'seo_wp_import';

	/**
	 * Nonce action shared by the AJAX endpoint.
	 */
	private const NONCE_ACTION = 'seo_wp_import';

	/**
	 * AJAX action name for a batch step.
	 */
	private const AJAX_ACTION = 'seo_wp_import_batch';

	/**
	 * AJAX action name for the explicit "deactivate the source plugin"
	 * click.
	 */
	private const AFTER_AJAX_ACTION = 'seo_wp_import_after';

	/**
	 * Option listing the sources an import has been run for.
	 */
	private const IMPORTED_OPTION = 'seo_wp_imported_sources';

	/**
	 * Sources this wizard knows how to import from, with their display
	 * labels.
	 *
	 * @var array<string,string>
	 */
	private const SOURCES = array(
		'yoast'     => 'Yoast SEO',
		'rank_math' => 'Rank Math',
		'aioseo'    => 'All in One SEO',
	);

	/**
	 * Registers the submenu page, its assets and the AJAX endpoint.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'handle_ajax' ) );
		add_action( 'wp_ajax_' . self::AFTER_AJAX_ACTION, array( $this, 'handle_after_ajax' ) );
	}

	/**
	 * Adds the Import submenu page.
	 */
	public function add_menu(): void {
		add_submenu_page(
			Settings::PAGE_SLUG,
			__( 'Import', 'cyrus-seo-toolkit' ),
			__( 'Import', 'cyrus-seo-toolkit' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Loads this page's script (and the shared admin stylesheet) on this
	 * page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function maybe_enqueue_assets( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, self::PAGE_SLUG ) ) {
			return;
		}

		wp_enqueue_style( 'seo-wp-admin', plugins_url( 'assets/admin/admin.css', \Seooptimierung\Toolkit\FILE ), array(), \Seooptimierung\Toolkit\VERSION );
		wp_enqueue_script( 'seo-wp-import-wizard', plugins_url( 'assets/admin/import-wizard.js', \Seooptimierung\Toolkit\FILE ), array(), \Seooptimierung\Toolkit\VERSION, true );

		wp_localize_script(
			'seo-wp-import-wizard',
			'seoWpImport',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( self::NONCE_ACTION ),
				'action'      => self::AJAX_ACTION,
				'afterAction' => self::AFTER_AJAX_ACTION,
				'i18n'        => array(
					'processing'       => __( 'Processing…', 'cyrus-seo-toolkit' ),
					'done'             => __( 'Done.', 'cyrus-seo-toolkit' ),
					'error'            => __( 'Something went wrong.', 'cyrus-seo-toolkit' ),
					'applying'         => __( 'Saving…', 'cyrus-seo-toolkit' ),
					'chooseFirst'      => __( 'Choose one of the two options first.', 'cyrus-seo-toolkit' ),
					'confirmReplace'   => __( 'Switch the other plugin off now? Its data stays in the database.', 'cyrus-seo-toolkit' ),
					'confirmRedirects' => __( 'Its redirects are NOT imported and stop working once it is switched off. Switch it off anyway?', 'cyrus-seo-toolkit' ),
					/* translators: {{processed}} and {{found}} are placeholders filled in by JavaScript, not sprintf() — keep them exactly as-is. */
					'progressSummary'  => __( '{{processed}} checked, {{found}} with data', 'cyrus-seo-toolkit' ),
				),
			)
		);
	}

	/**
	 * Renders the wizard page: one section per detected source.
	 */
	public function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$detector = new Detector();
		$detected = $detector->detected();

		echo '<div class="wrap seo-wp-import-wizard">';
		echo '<h1>' . esc_html__( 'Cyrus SEO Toolkit Import', 'cyrus-seo-toolkit' ) . '</h1>';

		if ( array() === $detected ) {
			echo '<p>' . esc_html__( 'No supported SEO plugin data was detected on this site.', 'cyrus-seo-toolkit' ) . '</p></div>';
			return;
		}

		echo '<p>' . esc_html__( 'Data was found from the plugins below. Object meta, term meta and (Yoast/Rank Math) global settings are imported; redirects are never migrated. Safe to re-run: a field already set in Cyrus SEO Toolkit — whether from a previous import or edited by hand — is never overwritten, so running this again only picks up new or previously-empty content.', 'cyrus-seo-toolkit' ) . '</p>';

		foreach ( $detected as $source ) {
			$this->render_source_section( $source, $detector->redirects_present( $source ) );
		}

		echo '</div>';
	}

	/**
	 * Renders one source's dry-run/import controls.
	 *
	 * @param string $source        Source key.
	 * @param bool   $has_redirects Whether redirect data was found for this source.
	 */
	private function render_source_section( string $source, bool $has_redirects ): void {
		printf( '<div class="seo-wp-import-source" data-seo-wp-source="%s">', esc_attr( $source ) );
		printf( '<h2>%s</h2>', esc_html( self::SOURCES[ $source ] ?? $source ) );

		if ( $has_redirects ) {
			echo '<p class="description">' . esc_html__( 'Redirects were also found for this plugin and will not be imported.', 'cyrus-seo-toolkit' ) . '</p>';
		}

		echo '<p>';
		echo '<button type="button" class="button seo-wp-import-run" data-seo-wp-dry-run="1">' . esc_html__( 'Dry run (preview only)', 'cyrus-seo-toolkit' ) . '</button> ';
		echo '<button type="button" class="button button-primary seo-wp-import-run" data-seo-wp-dry-run="0">' . esc_html__( 'Import now', 'cyrus-seo-toolkit' ) . '</button>';
		echo '</p>';
		echo '<div class="seo-wp-import-progress" hidden><progress max="100" value="0"></progress> <span class="seo-wp-import-status"></span></div>';
		echo '<div class="seo-wp-import-log"></div>';

		$this->render_after_import( $source, $has_redirects );

		echo '</div>';
	}

	/**
	 * Handles one AJAX batch step: runs one page of one stage for a
	 * source and reports what to call next.
	 */
	public function handle_ajax(): void {
		Ajax::run(
			'import:batch',
			self::NONCE_ACTION,
			function (): void {
				check_ajax_referer( self::NONCE_ACTION, 'nonce' );

				if ( ! current_user_can( self::CAPABILITY ) ) {
					Ajax::error( array( 'message' => __( 'You are not allowed to do this.', 'cyrus-seo-toolkit' ) ), 403 );
				}

				$source  = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
				$stage   = isset( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : 'posts';
				$page    = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
				$dry_run = ! empty( $_POST['dry_run'] );

				if ( ! isset( self::SOURCES[ $source ] ) ) {
					Ajax::error( array( 'message' => __( 'Unknown source.', 'cyrus-seo-toolkit' ) ), 400 );
				}

				$batch = new Batch();

				if ( 1 === $page && 'posts' === $stage ) {
					$batch->reset_log();
					$batch->log_skipped_redirects( $source );
				}

				switch ( $stage ) {
					case 'terms':
						$result     = $batch->run_terms_page( $source, $page, $dry_run );
						$next_stage = $result['has_more'] ? 'terms' : 'authors';
						break;
					case 'authors':
						$result     = $batch->run_authors_page( $source, $page, $dry_run );
						$next_stage = $result['has_more'] ? 'authors' : 'settings';
						break;
					case 'settings':
						$result     = $batch->run_settings( $source, $dry_run );
						$next_stage = 'done';
						break;
					case 'posts':
					default:
						$result     = $batch->run_posts_page( $source, $page, $dry_run );
						$next_stage = $result['has_more'] ? 'posts' : 'terms';
						break;
				}

				if ( 'done' === $next_stage && ! $dry_run ) {
					$imported   = (array) get_option( self::IMPORTED_OPTION, array() );
					$imported[] = $source;
					update_option( self::IMPORTED_OPTION, array_values( array_unique( $imported ) ), false );
				}

				$next_page = $next_stage === $stage ? $page + 1 : 1;

				Ajax::success(
					array(
						'done'      => 'done' === $next_stage,
						'stage'     => $next_stage,
						'page'      => $next_page,
						'processed' => $result['processed'],
						'entries'   => $result['log'],
					)
				);
			}
		);
	}

	/**
	 * The decision after an import: keep the other plugin and run alongside
	 * it, or let this plugin replace it. Shown once an import has run.
	 *
	 * @param string $source        Source key.
	 * @param bool   $has_redirects Whether the source holds redirects.
	 */
	private function render_after_import( string $source, bool $has_redirects ): void {
		$imported = (array) get_option( self::IMPORTED_OPTION, array() );
		$label    = PluginRegistry::label( $source );
		$current  = CoexistenceMode::source();
		$active   = '' !== PluginRegistry::active_plugin_file( $source );
		$network  = PluginRegistry::is_network_active( $source );

		printf(
			'<div class="seo-wp-import-after" data-seo-wp-redirects="%1$d" %2$s>',
			(int) $has_redirects,
			in_array( $source, $imported, true ) || $current === $source ? '' : 'hidden'
		);
		/* translators: %s: plugin name, e.g. "Yoast SEO". */
		echo '<h3>' . esc_html( sprintf( __( 'What happens with %s now?', 'cyrus-seo-toolkit' ), $label ) ) . '</h3>';

		if ( ! $active ) {
			/* translators: %s: plugin name, e.g. "Yoast SEO". */
			echo '<p>' . esc_html( sprintf( __( '%s is switched off. Cyrus SEO Toolkit prints the title and meta tags.', 'cyrus-seo-toolkit' ), $label ) ) . '</p></div>';
			return;
		}

		// Running alongside is only supported for Yoast SEO and Rank Math.
		if ( 'aioseo' !== $source ) {
			printf(
				'<p><label><input type="radio" name="seo_wp_after_%1$s" value="alongside" %2$s /> <strong>%3$s</strong><br />%4$s</label></p>',
				esc_attr( $source ),
				checked( $current, $source, false ),
				/* translators: %s: plugin name, e.g. "Yoast SEO". */
				esc_html( sprintf( __( 'Run alongside %s', 'cyrus-seo-toolkit' ), $label ) ),
				/* translators: %s: plugin name, e.g. "Yoast SEO". */
				esc_html( sprintf( __( '%s keeps printing titles, meta tags and schema; Cyrus SEO Toolkit adds everything else without duplicates.', 'cyrus-seo-toolkit' ), $label ) )
			);
		}

		if ( $network ) {
			/* translators: %s: plugin name, e.g. "Yoast SEO". */
			echo '<p class="description">' . esc_html( sprintf( __( '%s is active for the whole network, so it is not switched off from here. Deactivate it in the Network Admin when you are ready; that affects every site of the network.', 'cyrus-seo-toolkit' ), $label ) ) . '</p>';
		} else {
			printf(
				'<p><label><input type="radio" name="seo_wp_after_%1$s" value="replace" /> <strong>%2$s</strong><br />%3$s</label></p>',
				esc_attr( $source ),
				/* translators: %s: plugin name, e.g. "Yoast SEO". */
				esc_html( sprintf( __( 'Replace %s', 'cyrus-seo-toolkit' ), $label ) ),
				/* translators: %s: plugin name, e.g. "Yoast SEO". */
				esc_html( sprintf( __( '%s is switched off and Cyrus SEO Toolkit prints titles, meta tags and schema.', 'cyrus-seo-toolkit' ), $label ) )
			);
		}

		if ( $has_redirects ) {
			echo '<p class="notice notice-warning inline">' . esc_html__( 'Redirects are not imported. If you replace the plugin, export them there first and add them under Redirects (CSV import).', 'cyrus-seo-toolkit' ) . '</p>';
		}

		echo '<p><button type="button" class="button button-primary seo-wp-import-apply">' . esc_html__( 'Apply', 'cyrus-seo-toolkit' ) . '</button> <span class="seo-wp-import-apply-status"></span></p>';
		echo '</div>';
	}

	/**
	 * Applies the decision made after an import. Nothing here runs on its
	 * own. Switching the other plugin off also needs WordPress's own
	 * activate_plugins capability.
	 */
	public function handle_after_ajax(): void {
		Ajax::run(
			'import:after',
			self::NONCE_ACTION,
			function (): void {
				check_ajax_referer( self::NONCE_ACTION, 'nonce' );

				if ( ! current_user_can( self::CAPABILITY ) ) {
					Ajax::error( array( 'message' => __( 'You are not allowed to do this.', 'cyrus-seo-toolkit' ) ), 403 );
				}

				$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
				$mode   = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
				if ( ! isset( self::SOURCES[ $source ] ) || ! in_array( $mode, array( 'alongside', 'replace' ), true ) || ( 'alongside' === $mode && 'aioseo' === $source ) ) {
					Ajax::error( array( 'message' => __( 'Unknown source.', 'cyrus-seo-toolkit' ) ), 400 );
				}

				if ( 'replace' === $mode ) {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						Ajax::error( array( 'message' => __( 'You are not allowed to do this.', 'cyrus-seo-toolkit' ) ), 403 );
					}
					if ( PluginRegistry::is_network_active( $source ) ) {
						Ajax::error( array( 'message' => __( 'This plugin is active for the whole network. Deactivate it in the Network Admin.', 'cyrus-seo-toolkit' ) ), 400 );
					}
					if ( ! PluginRegistry::deactivate( $source ) ) {
						Ajax::error( array( 'message' => __( 'Could not deactivate it automatically — deactivate it from the Plugins screen.', 'cyrus-seo-toolkit' ) ), 500 );
					}
				}

				$settings                       = get_option( 'seo_wp_settings', array() );
				$settings                       = is_array( $settings ) ? $settings : array();
				$settings['coexistence_source'] = 'alongside' === $mode ? $source : '';
				update_option( 'seo_wp_settings', $settings );

				Ajax::success(
					array(
						'message' => 'alongside' === $mode
							? __( 'Saved: both run side by side.', 'cyrus-seo-toolkit' )
							: __( 'Saved: the other plugin is switched off.', 'cyrus-seo-toolkit' ),
					)
				);
			}
		);
	}
}
