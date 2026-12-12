<?php
/**
 * Abilities for AI assistants.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Support;

use Seooptimierung\Toolkit\Admin\ContentFreshness;
use Seooptimierung\Toolkit\Admin\DuplicateChecker;
use Seooptimierung\Toolkit\Admin\LinkAudit;
use Seooptimierung\Toolkit\Admin\RoleManager;
use Seooptimierung\Toolkit\Crawl\NotFoundMonitor;
use Seooptimierung\Toolkit\Crawl\Redirects;
use Seooptimierung\Toolkit\Media\AltText;
use Seooptimierung\Toolkit\Meta\Robots;
use Seooptimierung\Toolkit\Meta\TitleDescription;
use Seooptimierung\Toolkit\Sitemaps\SitemapNames;
use WP_Error;
use WP_Post;
use WP_Query;

/**
 * Registers the plugin's actions with the WordPress Abilities API (6.9+), so
 * that an AI assistant connected to the site, for example through the MCP
 * Adapter plugin, can read SEO data and make a few narrow changes.
 *
 * Nothing is registered until the site owner switches it on under Settings >
 * Crawl, and changes need a second switch. Every ability checks the same
 * permissions as the matching admin screen, so what an assistant may do is
 * what the signed-in user may do. Abilities are written for machines, so
 * their labels and descriptions are plain English and not translated.
 */
final class Abilities {

	/**
	 * Ability category slug, also the prefix of every ability name.
	 */
	public const CATEGORY = 'cyrus-seo-toolkit';

	/**
	 * Option key of the plugin settings.
	 */
	private const OPTION_KEY = 'seo_wp_settings';

	/**
	 * Largest page size a list may return.
	 */
	private const MAX_LIMIT = 100;

	/**
	 * Most posts one search for pages with missing data looks at.
	 */
	private const MAX_SCAN = 1000;

	/**
	 * Hooks the registration, but only when the site owner switched it on
	 * and WordPress has the Abilities API.
	 */
	public function register(): void {
		if ( ! function_exists( 'wp_register_ability' ) || ! self::enabled() ) {
			return;
		}

		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	/**
	 * Whether AI assistants may read.
	 */
	public static function enabled(): bool {
		return self::setting( 'abilities_enabled' );
	}

	/**
	 * Whether AI assistants may also change data.
	 */
	public static function writing_enabled(): bool {
		return self::enabled() && self::setting( 'abilities_write' );
	}

	/**
	 * Registers the ability category.
	 */
	public function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => 'Cyrus SEO Toolkit',
				'description' => 'Read SEO data of this site and make small, reversible changes.',
			)
		);
	}

	/**
	 * Registers every ability that is switched on.
	 */
	public function register_abilities(): void {
		foreach ( $this->definitions() as $name => $definition ) {
			if ( $definition['write'] && ! self::writing_enabled() ) {
				continue;
			}

			$args = array(
				'label'               => $definition['label'],
				'description'         => $definition['description'],
				'category'            => self::CATEGORY,
				'execute_callback'    => $definition['execute'],
				'permission_callback' => $definition['permission'],
				'output_schema'       => $definition['output'],
				'meta'                => array(
					'annotations'  => $definition['annotations'],
					// WordPress 7.1 and later use "public"; 6.9 and 7.0 use "show_in_rest"
					// and the MCP Adapter's own "mcp.public" flag.
					'public'       => true,
					'show_in_rest' => true,
					'mcp'          => array( 'public' => true ),
				),
			);

			if ( array() !== $definition['input'] ) {
				$args['input_schema'] = $definition['input'];

				// A call without any input is valid when nothing is required.
				if ( empty( $definition['input']['required'] ) ) {
					$args['input_schema']['default'] = array();
				}
			}

			wp_register_ability( self::CATEGORY . '/' . $name, $args );
		}
	}

	/**
	 * Every ability: label, description, schemas, callbacks and hints.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private function definitions(): array {
		$read  = array(
			'readonly'    => true,
			'destructive' => false,
			'idempotent'  => true,
		);
		$limit = array(
			'type'    => 'integer',
			'minimum' => 1,
			'maximum' => self::MAX_LIMIT,
			'default' => 50,
		);
		$skip  = array(
			'type'    => 'integer',
			'minimum' => 0,
			'default' => 0,
		);

		return array(
			'get-site-overview'       => array(
				'label'       => 'Get SEO overview of the site',
				'description' => 'Returns facts an SEO review starts from: plugin and WordPress version, whether search engines are blocked, staging flags, coexistence with Yoast or Rank Math, the sitemap address, and how many redirect rules and logged 404 paths exist.',
				'input'       => array(),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'get_site_overview' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['settings'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'get-page-seo'            => array(
				'label'       => 'Get SEO data of a page',
				'description' => 'Returns the stored title, description, focus keyword and noindex choice of one post or page, and the title and description the site really outputs after templates are applied. An empty stored value means the template is used.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'post_id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
					'required'             => array( 'post_id' ),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'get_page_seo' ),
				'permission'  => static fn( $input = null ): bool => self::can_edit_meta( $input ),
				'annotations' => $read,
				'write'       => false,
			),
			'find-pages-missing-meta' => array(
				'label'       => 'Find pages without a meta description or title',
				'description' => 'Lists published pages for which the site outputs no description (or no title). Looks at up to 1000 posts per call; if next_after_id is not 0, call again with it as after_id.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'field'     => array(
							'type'    => 'string',
							'enum'    => array( 'description', 'title' ),
							'default' => 'description',
						),
						'post_type' => array( 'type' => 'string' ),
						'limit'     => $limit,
						'after_id'  => $skip,
					),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'find_pages_missing_meta' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['bulk_editor'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'find-duplicate-meta'     => array(
				'label'       => 'Find duplicate titles and descriptions',
				'description' => 'Returns groups of posts that share the same title or description, from the last finished Duplicate Checker scan. It starts no scan: if available is false, the scan has to be run in wp-admin first.',
				'input'       => array(),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'find_duplicate_meta' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['duplicates'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'list-404s'               => array(
				'label'       => 'List logged 404 pages',
				'description' => 'Returns request paths that ended in a 404, most visited first, with hits, first and last seen and the last referrer. These are candidates for a redirect.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array( 'limit' => $limit ),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'list_404s' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['404_monitor'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'list-redirects'          => array(
				'label'       => 'List redirect rules',
				'description' => 'Returns the redirect rules with source, target, status code, whether the source is a regular expression, whether the rule is active and how often it was used.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'limit'  => $limit,
						'offset' => $skip,
					),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'list_redirects' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['redirects'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'get-link-audit'          => array(
				'label'       => 'Get link audit results',
				'description' => 'Returns the result of the last link audit: pages nothing links to, and broken links and redirect chains with the places that contain them. It starts no audit. If scanned_at is 0 no audit has finished yet.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array( 'limit' => $limit ),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'get_link_audit' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['link_audit'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'list-images-without-alt' => array(
				'label'       => 'List images without alt text',
				'description' => 'Returns images in the media library that have no alt text and are not marked as decorative, newest first, with the page they are attached to.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'limit'  => $limit,
						'offset' => $skip,
					),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'list_images_without_alt' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['settings'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'list-stale-content'      => array(
				'label'       => 'List content that was not updated for a long time',
				'description' => 'Returns published posts and pages whose last change is older than the given number of months, oldest first.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'months' => array(
							'type'    => 'integer',
							'enum'    => array( 3, 6, 12, 24, 36 ),
							'default' => 12,
						),
						'limit'  => $limit,
						'offset' => $skip,
					),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'list_stale_content' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['freshness'] ),
				'annotations' => $read,
				'write'       => false,
			),
			'update-page-seo'         => array(
				'label'       => 'Change SEO data of a page',
				'description' => 'Sets the title, description, focus keyword or noindex choice of one post or page. Only the fields you pass are changed; an empty string removes the stored value so the template applies again. noindex is one of default, noindex or index. Returns the page as get-page-seo does.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'post_id'       => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'title'         => array(
							'type'      => 'string',
							'maxLength' => 300,
						),
						'description'   => array(
							'type'      => 'string',
							'maxLength' => 1000,
						),
						'focus_keyword' => array(
							'type'      => 'string',
							'maxLength' => 200,
						),
						'noindex'       => array(
							'type' => 'string',
							'enum' => array( 'default', 'noindex', 'index' ),
						),
					),
					'required'             => array( 'post_id' ),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'update_page_seo' ),
				'permission'  => static fn( $input = null ): bool => self::can_edit_meta( $input ),
				'annotations' => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
				'write'       => true,
			),
			'create-redirect'         => array(
				'label'       => 'Create a redirect',
				'description' => 'Adds a redirect rule. source is a site path such as /old-page/ (or a regular expression when is_regex is true). target is a full address or a path starting with /; it is not needed for status 410 or 451. Refuses a source that already has a rule. Removes the source from the 404 log.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'source'   => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => Redirects::MAX_PATTERN_LENGTH,
						),
						'target'   => array(
							'type'      => 'string',
							'maxLength' => 2000,
						),
						'type'     => array(
							'type'    => 'integer',
							'enum'    => Redirects::TYPES,
							'default' => 301,
						),
						'is_regex' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
					'required'             => array( 'source' ),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'create_redirect' ),
				'permission'  => static fn(): bool => current_user_can( RoleManager::AREAS['redirects'] ),
				'annotations' => array(
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => false,
				),
				'write'       => true,
			),
			'set-image-alt'           => array(
				'label'       => 'Set the alt text of an image',
				'description' => 'Sets the alt text of one image in the media library, or marks it as decorative (no alt text needed). Replaces an existing alt text.',
				'input'       => array(
					'type'                 => 'object',
					'properties'           => array(
						'attachment_id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'alt'           => array(
							'type'      => 'string',
							'maxLength' => 500,
						),
						'decorative'    => array( 'type' => 'boolean' ),
					),
					'required'             => array( 'attachment_id' ),
					'additionalProperties' => false,
				),
				'output'      => array( 'type' => 'object' ),
				'execute'     => array( $this, 'set_image_alt' ),
				'permission'  => static fn( $input = null ): bool => self::can_edit_attachment( $input ),
				'annotations' => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
				'write'       => true,
			),
		);
	}

	/**
	 * Reads one on/off switch from the plugin settings.
	 *
	 * @param string $key Settings key.
	 */
	private static function setting( string $key ): bool {
		$settings = get_option( self::OPTION_KEY, array() );

		return is_array( $settings ) && ! empty( $settings[ $key ] );
	}

	/**
	 * Whether the user may edit the SEO fields of the post named in the input.
	 *
	 * @param mixed $input Ability input.
	 */
	private static function can_edit_meta( $input ): bool {
		$id = is_array( $input ) ? (int) ( $input['post_id'] ?? 0 ) : 0;

		return $id > 0 && current_user_can( 'edit_post', $id ) && current_user_can( RoleManager::AREAS['meta'] );
	}

	/**
	 * Whether the user may edit the alt text of the image named in the input.
	 *
	 * @param mixed $input Ability input.
	 */
	private static function can_edit_attachment( $input ): bool {
		$id = is_array( $input ) ? (int) ( $input['attachment_id'] ?? 0 ) : 0;

		return $id > 0 && current_user_can( 'edit_post', $id ) && current_user_can( RoleManager::AREAS['settings'] );
	}

	/**
	 * Keeps a requested page size inside the allowed range.
	 *
	 * @param mixed $input Ability input.
	 */
	private static function limit( $input ): int {
		$limit = is_array( $input ) && isset( $input['limit'] ) ? (int) $input['limit'] : 50;

		return max( 1, min( self::MAX_LIMIT, $limit ) );
	}

	/**
	 * Reads a non-negative integer from the input.
	 *
	 * @param mixed  $input Ability input.
	 * @param string $key   Input key.
	 */
	private static function whole( $input, string $key ): int {
		return is_array( $input ) && isset( $input[ $key ] ) ? max( 0, (int) $input[ $key ] ) : 0;
	}

	/**
	 * A timestamp as an ISO 8601 string, or an empty string for 0.
	 *
	 * @param int $timestamp Unix timestamp.
	 */
	private static function iso( int $timestamp ): string {
		return $timestamp > 0 ? gmdate( 'c', $timestamp ) : '';
	}

	/**
	 * The public post types worth listing, without attachments.
	 *
	 * @return string[]
	 */
	private static function post_types(): array {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );

		return array_values( $types );
	}

	/**
	 * Builds a WP_Error in this plugin's namespace.
	 *
	 * @param string $code    Short error code.
	 * @param string $message What went wrong.
	 * @param int    $status  HTTP status for the REST route.
	 */
	private static function error( string $code, string $message, int $status = 400 ): WP_Error {
		return new WP_Error( 'cyrus_seo_toolkit_' . $code, $message, array( 'status' => $status ) );
	}

	/**
	 * The SEO data of one post: what is stored, and what the site outputs.
	 *
	 * @param WP_Post $post The post.
	 * @return array<string,mixed>
	 */
	private static function page_data( WP_Post $post ): array {
		$resolver = new TitleDescription();
		$noindex  = (string) get_post_meta( $post->ID, Robots::META_NOINDEX, true );
		$source   = CoexistenceMode::source();

		return array(
			'post_id'     => (int) $post->ID,
			'post_type'   => $post->post_type,
			'status'      => $post->post_status,
			'post_title'  => $post->post_title,
			'permalink'   => (string) get_permalink( $post ),
			'coexistence' => $source,
			'stored'      => array(
				'title'         => (string) get_post_meta( $post->ID, CoexistenceMode::meta_key( 'title' ) ?? TitleDescription::META_TITLE, true ),
				'description'   => (string) get_post_meta( $post->ID, CoexistenceMode::meta_key( 'description' ) ?? TitleDescription::META_DESCRIPTION, true ),
				'focus_keyword' => (string) get_post_meta( $post->ID, '_seo_wp_focus_keyword', true ),
				'noindex'       => '1' === $noindex ? 'noindex' : ( '0' === $noindex ? 'index' : 'default' ),
			),
			'effective'   => array(
				'title'       => $resolver->resolve_title_for_post( $post ),
				'description' => $resolver->resolve_description_for_post( $post ),
			),
			'indexable'   => ! Robots::post_is_noindex( $post ),
		);
	}

	/**
	 * Overview of the site.
	 *
	 * @return array<string,mixed>
	 */
	public function get_site_overview(): array {
		$settings = get_option( self::OPTION_KEY, array() );
		$settings = is_array( $settings ) ? $settings : array();
		$host     = (string) wp_parse_url( home_url(), PHP_URL_HOST );

		return array(
			'plugin_version'         => \Seooptimierung\Toolkit\VERSION,
			'wordpress_version'      => get_bloginfo( 'version' ),
			'site_url'               => home_url( '/' ),
			'language'               => get_locale(),
			'search_engines_blocked' => '0' === (string) get_option( 'blog_public', '1' ),
			'staging_noindex'        => ! empty( $settings['staging_noindex'] ),
			'looks_like_staging'     => StagingDetector::looks_like_staging_host( $host ),
			'coexistence'            => CoexistenceMode::source(),
			'sitemap_url'            => SitemapNames::index_url(),
			'llms_txt_enabled'       => ! array_key_exists( 'enable_llms_txt', $settings ) || ! empty( $settings['enable_llms_txt'] ),
			'redirect_rules'         => count( Redirects::all() ),
			'logged_404_paths'       => count( NotFoundMonitor::all() ),
			'changes_allowed'        => self::writing_enabled(),
		);
	}

	/**
	 * SEO data of one page.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>|WP_Error
	 */
	public function get_page_seo( $input = null ) {
		$post = get_post( is_array( $input ) ? (int) ( $input['post_id'] ?? 0 ) : 0 );

		return $post instanceof WP_Post ? self::page_data( $post ) : self::error( 'not_found', 'No post with this ID.', 404 );
	}

	/**
	 * Published pages for which the site outputs no description or title.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>
	 */
	public function find_pages_missing_meta( $input = null ): array {
		$field    = is_array( $input ) && 'title' === ( $input['field'] ?? '' ) ? 'title' : 'description';
		$types    = self::post_types();
		$wanted   = is_array( $input ) ? sanitize_key( (string) ( $input['post_type'] ?? '' ) ) : '';
		$types    = '' !== $wanted && in_array( $wanted, $types, true ) ? array( $wanted ) : $types;
		$limit    = self::limit( $input );
		$cursor   = self::whole( $input, 'after_id' );
		$resolver = new TitleDescription();
		$items    = array();
		$scanned  = 0;
		$more     = false;

		while ( ! $more ) {
			$filter = static function ( string $where ) use ( &$cursor ): string {
				global $wpdb;

				return $where . $wpdb->prepare( " AND {$wpdb->posts}.ID > %d", $cursor ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- only the table name is interpolated; the ID is bound.
			};
			add_filter( 'posts_where', $filter );
			$ids = get_posts(
				array(
					'post_type'        => $types,
					'post_status'      => 'publish',
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'posts_per_page'   => 100,
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);
			remove_filter( 'posts_where', $filter );

			foreach ( $ids as $id ) {
				$post = get_post( (int) $id );
				++$scanned;
				$cursor = (int) $id;

				if ( $post instanceof WP_Post ) {
					$value = 'title' === $field ? $resolver->resolve_title_for_post( $post ) : $resolver->resolve_description_for_post( $post );
					if ( '' === trim( $value ) ) {
						$items[] = array(
							'post_id'    => (int) $post->ID,
							'post_type'  => $post->post_type,
							'post_title' => $post->post_title,
							'permalink'  => (string) get_permalink( $post ),
						);
					}
				}

				if ( count( $items ) >= $limit || $scanned >= self::MAX_SCAN ) {
					$more = true;
					break;
				}
			}

			if ( count( $ids ) < 100 ) {
				break;
			}
		}

		return array(
			'field'         => $field,
			'items'         => $items,
			'scanned'       => $scanned,
			'next_after_id' => $more ? $cursor : 0,
		);
	}

	/**
	 * Groups of posts sharing a title or description.
	 *
	 * @return array<string,mixed>
	 */
	public function find_duplicate_meta(): array {
		$report = DuplicateChecker::stored_report();

		return array(
			'available'    => $report['scanned_at'] > 0,
			'scanned_at'   => self::iso( $report['scanned_at'] ),
			'titles'       => array_slice( $report['titles'], 0, self::MAX_LIMIT ),
			'descriptions' => array_slice( $report['descriptions'], 0, self::MAX_LIMIT ),
		);
	}

	/**
	 * Logged 404 paths, most visited first.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>
	 */
	public function list_404s( $input = null ): array {
		$log = NotFoundMonitor::all();
		uasort( $log, static fn ( array $a, array $b ): int => (int) ( $b['hits'] ?? 0 ) <=> (int) ( $a['hits'] ?? 0 ) );

		$items = array();
		foreach ( array_slice( $log, 0, self::limit( $input ), true ) as $path => $entry ) {
			$items[] = array(
				'path'       => (string) $path,
				'hits'       => (int) ( $entry['hits'] ?? 0 ),
				'first_seen' => self::iso( (int) ( $entry['first_seen'] ?? 0 ) ),
				'last_seen'  => self::iso( (int) ( $entry['last_seen'] ?? 0 ) ),
				'referrer'   => (string) ( $entry['referrer'] ?? '' ),
			);
		}

		return array(
			'total' => count( $log ),
			'items' => $items,
		);
	}

	/**
	 * Redirect rules.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>
	 */
	public function list_redirects( $input = null ): array {
		$rules = Redirects::all();
		ksort( $rules );

		$items = array();
		foreach ( array_slice( $rules, self::whole( $input, 'offset' ), self::limit( $input ), true ) as $id => $rule ) {
			$items[] = array(
				'id'       => (int) $id,
				'source'   => (string) ( $rule['source'] ?? '' ),
				'target'   => (string) ( $rule['target'] ?? '' ),
				'type'     => (int) ( $rule['type'] ?? 301 ),
				'active'   => ! empty( $rule['active'] ),
				'is_regex' => ! empty( $rule['is_regex'] ),
				'hits'     => (int) ( $rule['hits'] ?? 0 ),
			);
		}

		return array(
			'total' => count( $rules ),
			'items' => $items,
		);
	}

	/**
	 * The stored result of the last link audit.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>
	 */
	public function get_link_audit( $input = null ): array {
		$report = LinkAudit::report();
		$limit  = self::limit( $input );

		$orphans = array();
		foreach ( array_slice( $report['orphans'], 0, $limit ) as $id ) {
			$orphans[] = array(
				'post_id'    => (int) $id,
				'post_title' => get_the_title( (int) $id ),
				'permalink'  => (string) get_permalink( (int) $id ),
			);
		}

		$findings = array();
		foreach ( array_slice( $report['findings'], 0, $limit, true ) as $url => $entry ) {
			$sources = array();
			foreach ( (array) ( $entry['sources'] ?? array() ) as $source ) {
				$source    = is_numeric( $source ) ? array(
					'type'    => 'content',
					'post_id' => (int) $source,
				) : (array) $source;
				$sources[] = array_filter(
					array(
						'type'    => (string) ( $source['type'] ?? 'content' ),
						'post_id' => isset( $source['post_id'] ) ? (int) $source['post_id'] : null,
						'label'   => isset( $source['label'] ) ? (string) $source['label'] : null,
					),
					static fn ( $value ): bool => null !== $value
				);
			}

			$findings[] = array(
				'url'        => (string) $url,
				'finding'    => (string) ( $entry['type'] ?? 'broken' ),
				'status'     => (string) ( $entry['status'] ?? '' ),
				'final_url'  => (string) ( $entry['final_url'] ?? '' ),
				'chain'      => array_values( array_map( 'strval', (array) ( $entry['chain'] ?? array() ) ) ),
				'found_in'   => $sources,
				'checked_at' => self::iso( (int) ( $entry['checked_at'] ?? 0 ) ),
			);
		}

		return array(
			'scanned_at'    => self::iso( $report['scanned_at'] ),
			'orphan_total'  => count( $report['orphans'] ),
			'orphans'       => $orphans,
			'finding_total' => count( $report['findings'] ),
			'findings'      => $findings,
		);
	}

	/**
	 * Images without alt text.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>
	 */
	public function list_images_without_alt( $input = null ): array {
		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => self::limit( $input ),
				'offset'         => self::whole( $input, 'offset' ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a list of images that lack a meta value; there is no other way to express it.
					'relation' => 'AND',
					array(
						'relation' => 'OR',
						array(
							'key'     => '_wp_attachment_image_alt',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => '_wp_attachment_image_alt',
							'value'   => '',
							'compare' => '=',
						),
					),
					array(
						'key'     => AltText::META_DECORATIVE,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		$items = array();
		foreach ( $query->posts as $image ) {
			$parent  = $image->post_parent > 0 ? get_post( (int) $image->post_parent ) : null;
			$items[] = array(
				'attachment_id' => (int) $image->ID,
				'title'         => $image->post_title,
				'file'          => wp_basename( (string) get_attached_file( $image->ID ) ),
				'url'           => (string) wp_get_attachment_url( $image->ID ),
				'used_on'       => $parent instanceof WP_Post ? array(
					'post_id'    => (int) $parent->ID,
					'post_title' => $parent->post_title,
					'permalink'  => (string) get_permalink( $parent ),
				) : null,
			);
		}

		return array(
			'total' => (int) $query->found_posts,
			'items' => $items,
		);
	}

	/**
	 * Published content that was not changed for a long time.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>
	 */
	public function list_stale_content( $input = null ): array {
		$months = ContentFreshness::normalise_threshold( is_array( $input ) ? (int) ( $input['months'] ?? 12 ) : 12 );
		$cutoff = ContentFreshness::cutoff_timestamp( $months, time() );
		$query  = new WP_Query(
			array(
				'post_type'              => self::post_types(),
				'post_status'            => 'publish',
				'posts_per_page'         => self::limit( $input ),
				'offset'                 => self::whole( $input, 'offset' ),
				'orderby'                => 'modified',
				'order'                  => 'ASC',
				'date_query'             => array(
					array(
						'column' => 'post_modified',
						'before' => gmdate( 'Y-m-d H:i:s', $cutoff ),
					),
				),
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$items[] = array(
				'post_id'       => (int) $post->ID,
				'post_type'     => $post->post_type,
				'post_title'    => $post->post_title,
				'permalink'     => (string) get_permalink( $post ),
				'last_modified' => mysql2date( 'c', $post->post_modified_gmt, false ),
			);
		}

		return array(
			'months' => $months,
			'total'  => (int) $query->found_posts,
			'items'  => $items,
		);
	}

	/**
	 * Changes the SEO data of one page.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>|WP_Error
	 */
	public function update_page_seo( $input = null ) {
		$input = is_array( $input ) ? $input : array();
		$post  = get_post( (int) ( $input['post_id'] ?? 0 ) );

		if ( ! $post instanceof WP_Post ) {
			return self::error( 'not_found', 'No post with this ID.', 404 );
		}

		$type = get_post_type_object( $post->post_type );
		if ( null === $type || ! $type->public ) {
			return self::error( 'not_public', 'This content type is not public, so it has no SEO data.' );
		}

		$known = array( 'title', 'description', 'focus_keyword', 'noindex' );
		if ( array() === array_intersect( $known, array_keys( $input ) ) ) {
			return self::error( 'nothing_to_change', 'Pass at least one of title, description, focus_keyword or noindex.' );
		}

		if ( isset( $input['title'] ) ) {
			self::save_meta( $post->ID, CoexistenceMode::meta_key( 'title' ) ?? TitleDescription::META_TITLE, sanitize_text_field( (string) $input['title'] ) );
		}
		if ( isset( $input['description'] ) ) {
			self::save_meta( $post->ID, CoexistenceMode::meta_key( 'description' ) ?? TitleDescription::META_DESCRIPTION, sanitize_textarea_field( (string) $input['description'] ) );
		}
		if ( isset( $input['focus_keyword'] ) ) {
			self::save_meta( $post->ID, '_seo_wp_focus_keyword', sanitize_text_field( (string) $input['focus_keyword'] ) );
		}
		if ( isset( $input['noindex'] ) ) {
			$values = array(
				'noindex' => '1',
				'index'   => '0',
			);
			self::save_meta( $post->ID, Robots::META_NOINDEX, $values[ (string) $input['noindex'] ] ?? '' );
		}

		return self::page_data( $post );
	}

	/**
	 * Adds a redirect rule.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>|WP_Error
	 */
	public function create_redirect( $input = null ) {
		$input    = is_array( $input ) ? $input : array();
		$is_regex = ! empty( $input['is_regex'] );
		$type     = isset( $input['type'] ) ? (int) $input['type'] : 301;
		$raw      = trim( (string) ( $input['source'] ?? '' ) );
		$target   = trim( (string) ( $input['target'] ?? '' ) );

		if ( ! in_array( $type, Redirects::TYPES, true ) ) {
			return self::error( 'bad_type', 'The status code must be one of 301, 302, 307, 410 or 451.' );
		}

		if ( $is_regex ) {
			if ( ! Redirects::is_valid_regex( $raw ) ) {
				return self::error( 'bad_pattern', 'The regular expression is empty, too long, unsafe or invalid.' );
			}
			$source = $raw;
		} else {
			$source = Redirects::normalize_path( $raw );
		}

		if ( in_array( $type, array( 410, 451 ), true ) ) {
			$target = '';
		} else {
			if ( '' === $target || 0 === strpos( $target, '//' ) || ( 0 !== strpos( $target, '/' ) && 1 !== preg_match( '#^https?://#i', $target ) ) ) {
				return self::error( 'bad_target', 'The target must be a full http(s) address or a path that starts with a single slash.' );
			}
			$target = esc_url_raw( $target );
			if ( '' === $target ) {
				return self::error( 'bad_target', 'The target is not a valid address.' );
			}
			if ( ! $is_regex && Redirects::normalize_path( $target ) === $source && ( 0 === strpos( $target, '/' ) || wp_parse_url( $target, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				return self::error( 'loop', 'The target is the same address as the source.' );
			}
		}

		foreach ( Redirects::all() as $id => $rule ) {
			if ( (string) ( $rule['source'] ?? '' ) === $source && ! empty( $rule['is_regex'] ) === $is_regex ) {
				return self::error( 'exists', sprintf( 'A rule for this source already exists (ID %d).', (int) $id ), 409 );
			}
		}

		$id = Redirects::save(
			0,
			array(
				'source'   => $source,
				'target'   => $target,
				'type'     => $type,
				'active'   => true,
				'is_regex' => $is_regex,
			)
		);

		if ( ! $is_regex ) {
			NotFoundMonitor::forget( $source );
		}

		return array(
			'id'       => $id,
			'source'   => $source,
			'target'   => $target,
			'type'     => $type,
			'active'   => true,
			'is_regex' => $is_regex,
		);
	}

	/**
	 * Sets the alt text of an image, or marks it as decorative.
	 *
	 * @param mixed $input Ability input.
	 * @return array<string,mixed>|WP_Error
	 */
	public function set_image_alt( $input = null ) {
		$input = is_array( $input ) ? $input : array();
		$id    = (int) ( $input['attachment_id'] ?? 0 );

		if ( ! wp_attachment_is_image( $id ) ) {
			return self::error( 'not_an_image', 'This ID is not an image in the media library.', 404 );
		}

		if ( ! isset( $input['alt'] ) && ! isset( $input['decorative'] ) ) {
			return self::error( 'nothing_to_change', 'Pass alt or decorative.' );
		}

		$decorative = ! empty( $input['decorative'] );
		$alt        = $decorative ? '' : sanitize_text_field( (string) ( $input['alt'] ?? '' ) );

		if ( $decorative ) {
			update_post_meta( $id, AltText::META_DECORATIVE, '1' );
			update_post_meta( $id, '_wp_attachment_image_alt', '' );
		} else {
			delete_post_meta( $id, AltText::META_DECORATIVE );
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		}

		return array(
			'attachment_id' => $id,
			'alt'           => $alt,
			'decorative'    => $decorative,
		);
	}

	/**
	 * Stores a value, or removes the meta when the value is empty.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $value   Value; an empty string deletes.
	 */
	private static function save_meta( int $post_id, string $key, string $value ): void {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
			return;
		}

		update_post_meta( $post_id, $key, $value );
	}
}
