<?php
/**
 * Plugin bootstrap and hook registration container.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit;

use Seooptimierung\Toolkit\Admin\CriticalCssPage;
use Seooptimierung\Toolkit\Admin\RecommendedSetupSection;
use Seooptimierung\Toolkit\Admin\AuthorFields;
use Seooptimierung\Toolkit\Admin\BulkEditor;
use Seooptimierung\Toolkit\Admin\ContentFreshness;
use Seooptimierung\Toolkit\Admin\Diagnostics;
use Seooptimierung\Toolkit\Admin\DuplicateChecker;
use Seooptimierung\Toolkit\Admin\GoogleIndexingPage;
use Seooptimierung\Toolkit\Admin\ImportWizard;
use Seooptimierung\Toolkit\Admin\ImageSeo;
use Seooptimierung\Toolkit\Admin\IndexNowPage;
use Seooptimierung\Toolkit\Admin\LinkAudit;
use Seooptimierung\Toolkit\Admin\LinkSuggestions;
use Seooptimierung\Toolkit\Admin\MenuOrder;
use Seooptimierung\Toolkit\Admin\Metabox;
use Seooptimierung\Toolkit\Admin\NotFoundMonitorPage;
use Seooptimierung\Toolkit\Admin\RedirectsPage;
use Seooptimierung\Toolkit\Admin\RoleManager;
use Seooptimierung\Toolkit\Admin\Settings;
use Seooptimierung\Toolkit\Crawl\GoogleIndexing;
use Seooptimierung\Toolkit\Crawl\ImageLinks;
use Seooptimierung\Toolkit\Crawl\IndexNow;
use Seooptimierung\Toolkit\Crawl\HumansTxt;
use Seooptimierung\Toolkit\Crawl\LlmsTxt;
use Seooptimierung\Toolkit\Crawl\NotFoundMonitor;
use Seooptimierung\Toolkit\Crawl\Redirects;
use Seooptimierung\Toolkit\Crawl\RobotsTxt;
use Seooptimierung\Toolkit\Crawl\SlugRedirects;
use Seooptimierung\Toolkit\Crawl\SpecialArchives;
use Seooptimierung\Toolkit\Crawl\StagingProtection;
use Seooptimierung\Toolkit\Crawl\Verification;
use Seooptimierung\Toolkit\Frontend\Blocks;
use Seooptimierung\Toolkit\Frontend\Head;
use Seooptimierung\Toolkit\Media\AltText;
use Seooptimierung\Toolkit\Performance\AssetOptimizer;
use Seooptimierung\Toolkit\Performance\Optimizations;
use Seooptimierung\Toolkit\Performance\ServerHeaders;
use Seooptimierung\Toolkit\Sitemaps\Router;
use Seooptimierung\Toolkit\Wpml\StringTranslation;
use Seooptimierung\Toolkit\Support\Abilities;
use Seooptimierung\Toolkit\Support\PostTypes;
use Seooptimierung\Toolkit\Support\Secrets;

/**
 * Singleton container responsible for wiring up all plugin modules.
 */
final class Plugin {

	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Get the shared plugin instance.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor, use instance() instead.
	 */
	private function __construct() {}

	/**
	 * Boot the plugin on plugins_loaded.
	 */
	public function init(): void {

		// Translations shipped inside the plugin (languages/). Runs before any
		// string is used; a language pack from WordPress.org still works as well.
		add_action( 'init', array( self::class, 'load_bundled_translations' ), 0 );

		// A plugin update replaces the files without running the activation
		// hook, so rewrite rules added in a new version (sitemap names,
		// llms.txt, ...) would stay unknown until someone flushed by hand.
		// Runs after every other init callback has registered its rules.
		add_action( 'init', array( self::class, 'maybe_flush_rewrite_rules' ), 99 );

		// Version 1.13.1 dropped the direct AI and translation provider connections;
		// keys saved by an earlier version are deleted once.
		add_action( 'admin_init', array( self::class, 'maybe_remove_provider_keys' ) );
		add_action( 'admin_init', array( self::class, 'maybe_switch_off_private_types' ) );

		( new Head() )->register();
		( new AltText() )->register();
		( new Blocks() )->register();
		( new Router() )->register();
		( new StringTranslation() )->register();
		// Registered unconditionally (not only under is_admin()): the
		// user_has_cap filter it adds must be active for any capability
		// check anywhere, not just while rendering wp-admin screens.
		( new RoleManager() )->register();
		// Also unconditional: its WP-Cron hook must fire on wp-cron.php
		// requests, which are never is_admin().
		( new LinkAudit() )->register();

		( new RobotsTxt() )->register();
		( new LlmsTxt() )->register();
		( new HumansTxt() )->register();
		( new Verification() )->register();
		( new SpecialArchives() )->register();
		( new IndexNow() )->register();
		( new ImageLinks() )->register();
		( new Redirects() )->register();
		( new SlugRedirects() )->register();
		( new NotFoundMonitor() )->register();
		( new GoogleIndexing() )->register();
		( new ServerHeaders() )->register();
		( new Optimizations() )->register();
		( new AssetOptimizer() )->register();
		( new StagingProtection() )->register();
		( new Abilities() )->register();

		if ( is_admin() ) {
			( new Metabox() )->register();
			( new AuthorFields() )->register();
			( new ImageSeo() )->register();
			( new LinkSuggestions() )->register();
			( new Settings() )->register();
			( new BulkEditor() )->register();
			( new ImportWizard() )->register();
			( new Diagnostics() )->register();
			( new RedirectsPage() )->register();
			( new NotFoundMonitorPage() )->register();
			( new GoogleIndexingPage() )->register();
			( new IndexNowPage() )->register();
			( new DuplicateChecker() )->register();
			( new ContentFreshness() )->register();
			( new RecommendedSetupSection() )->register();
			( new CriticalCssPage() )->register();
			( new MenuOrder() )->register();
		}
	}

	/**
	 * Loads the translation bundled in languages/ for the current locale. A
	 * variant without its own file (de_AT, es_MX, ...) uses the language's
	 * main file, see translation_candidates().
	 */
	public static function load_bundled_translations(): void {
		$locale = determine_locale();

		foreach ( self::translation_candidates( $locale ) as $candidate ) {
			$file = DIR . '/languages/cyrus-seo-toolkit-' . $candidate . '.mo';

			if ( is_readable( $file ) ) {
				load_textdomain( 'cyrus-seo-toolkit', $file, $locale );
				return;
			}
		}
	}

	/**
	 * Translation files to try for a locale, best first.
	 *
	 * @param string $locale WordPress locale.
	 * @return string[]
	 */
	public static function translation_candidates( string $locale ): array {
		$main     = array(
			'ar' => 'ar',
			'da' => 'da_DK',
			'de' => 'de_DE',
			'es' => 'es_ES',
			'fr' => 'fr_FR',
			'it' => 'it_IT',
			'nl' => 'nl_NL',
			'ru' => 'ru_RU',
			'sv' => 'sv_SE',
		);
		$language = explode( '_', $locale )[0];

		return isset( $main[ $language ] ) && $main[ $language ] !== $locale ? array( $locale, $main[ $language ] ) : array( $locale );
	}

	/**
	 * Flushes rewrite rules once per plugin version.
	 */
	public static function maybe_flush_rewrite_rules(): void {
		if ( VERSION === get_option( 'seo_wp_rewrite_version' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( 'seo_wp_rewrite_version', VERSION, true );
	}

	/**
	 * Deletes the API keys and model overrides of the removed external AI
	 * connections, once.
	 */
	public static function maybe_remove_provider_keys(): void {
		if ( get_option( 'seo_wp_provider_keys_removed' ) ) {
			return;
		}

		Secrets::purge( array( 'ai_anthropic_key', 'ai_openai_key', 'ai_deepl_key', 'ai_anthropic_model', 'ai_openai_model' ) );
		update_option( 'seo_wp_provider_keys_removed', 1, false );
	}

	/**
	 * Until 1.15.2 every public post type started switched on, so a saved
	 * Sitemaps tab holds "on" for invoices and the like without anyone
	 * having chosen it. Clears that once; switching a type on afterwards
	 * stays.
	 */
	public static function maybe_switch_off_private_types(): void {
		if ( get_option( 'seo_wp_private_types_off' ) ) {
			return;
		}

		$settings = get_option( 'seo_wp_settings', array() );

		if ( is_array( $settings ) ) {
			$changed = false;
			foreach ( get_post_types( array( 'public' => true ), 'names' ) as $post_type ) {
				if ( array_key_exists( "sitemap_include_{$post_type}", $settings ) && PostTypes::is_private( $post_type ) ) {
					unset( $settings[ "sitemap_include_{$post_type}" ] );
					$changed = true;
				}
			}
			if ( $changed ) {
				update_option( 'seo_wp_settings', $settings );
			}
		}

		update_option( 'seo_wp_private_types_off', 1, false );
	}

	/**
	 * Runs on plugin activation.
	 */
	public static function activate(): void {
		// Read on nearly every front-end request across many classes;
		// guaranteeing it's autoloaded (a no-op if it already exists,
		// preserving whatever autoload state it already has) means every
		// one of those reads is an in-memory array lookup, never a query.
		// A new installation starts without the sitemaps most sites don't want.
		// An existing settings array is never touched.
		add_option(
			'seo_wp_settings',
			array(
				'enable_news_sitemap'             => false,
				'sitemap_include_tax_post_tag'    => false,
				'sitemap_include_tax_post_format' => false,
			),
			'',
			'yes'
		);

		flush_rewrite_rules();
	}

	/**
	 * Runs on plugin deactivation.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'seo_wp_check_links_batch' );

		flush_rewrite_rules();
	}
}
