<?php
/**
 * Tests for conflict detection, home page check, generator tags, per-type
 * noindex and the identity fields.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seooptimierung\Toolkit\Meta\Robots;
use Seooptimierung\Toolkit\Performance\Optimizations;
use Seooptimierung\Toolkit\Schema\Nodes\Organization;
use Seooptimierung\Toolkit\Sitemaps\Inclusion;
use Seooptimierung\Toolkit\Support\HomeMeta;
use Seooptimierung\Toolkit\Support\PerformancePlugins;
use Seooptimierung\Toolkit\Support\PostTypes;
use Seooptimierung\Toolkit\Support\RecommendedSetup;

/**
 * @covers \Seooptimierung\Toolkit\Support\PerformancePlugins
 * @covers \Seooptimierung\Toolkit\Support\HomeMeta
 */
final class SiteChecksTest extends TestCase {

	/**
	 * Every test starts with empty settings.
	 */
	protected function setUp(): void {
		$GLOBALS['seo_wp_test_options'] = array( 'seo_wp_settings' => array() );
	}

	/**
	 * A security header that already arrives is not ticked in advance.
	 */
	public function test_sent_header_is_not_preselected(): void {
		$items = array_column( RecommendedSetup::catalogue( array( 'sent_headers' => array( 'x-frame-options' ) ) ), 'preselect', 'key' );

		$this->assertFalse( $items['sec_x_frame_options'] );
		$this->assertTrue( $items['sec_referrer_policy'] );
	}

	/**
	 * The sitemap suggestions are offered to existing sites and switch off.
	 */
	public function test_sitemap_suggestions_switch_off(): void {
		$result = RecommendedSetup::apply( array(), array(), array( 'sitemap_include_tax_post_format', 'enable_news_sitemap' ) );

		$this->assertFalse( $result['settings']['sitemap_include_tax_post_format'] );
		$this->assertFalse( $result['settings']['enable_news_sitemap'] );
		$this->assertSame( array(), RecommendedSetup::undo( $result['settings'], $result['backup'] ) );
	}

	/**
	 * Only known plugin files are named.
	 */
	public function test_performance_plugins_are_detected(): void {
		$this->assertSame(
			array( 'WP Rocket', 'Autoptimize' ),
			PerformancePlugins::detect( array( 'autoptimize/autoptimize.php', 'akismet/akismet.php', 'wp-rocket/wp-rocket.php' ) )
		);
		$this->assertSame( array(), PerformancePlugins::detect( array( 'akismet/akismet.php' ) ) );
	}

	/**
	 * Title and description are reported separately.
	 */
	public function test_home_page_gaps(): void {
		$this->assertSame( array( 'title', 'description' ), HomeMeta::missing( '', '', '' ) );
		$this->assertSame( array( 'description' ), HomeMeta::missing( '', 'Own title', '  ' ) );
		$this->assertSame( array(), HomeMeta::missing( '{sitename} - tools', '', 'Text' ) );
	}

	/**
	 * Generator tags go, every other tag stays.
	 */
	public function test_generator_tags_are_removed(): void {
		$head = "<meta charset=\"utf-8\">\n"
			. "<meta name=\"generator\" content=\"Site Kit by Google 1.2\" />\n"
			. "<meta content='A > B' name='generator'>\n"
			. "<meta name=generator content=x>\n"
			. "<meta name=\"description\" content=\"A generator of ideas\">\n"
			. "<meta data-name=\"generator\" content=\"kept\">\n";

		$this->assertSame(
			"<meta charset=\"utf-8\">\n<meta name=\"description\" content=\"A generator of ideas\">\n<meta data-name=\"generator\" content=\"kept\">\n",
			Optimizations::strip_generator_tags( $head )
		);
	}

	/**
	 * Only the head is filtered.
	 */
	public function test_generator_tags_in_the_body_stay(): void {
		$page = '<head><meta name="generator" content="a"></head><body><meta name="generator" content="b"></body>';

		$this->assertSame(
			'<head></head><body><meta name="generator" content="b"></body>',
			Optimizations::strip_head_generator_tags( $page )
		);
	}

	/**
	 * A noindexed type leaves the sitemap and is not announced.
	 */
	public function test_noindexed_type_is_not_listed(): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_settings'] = array(
			Robots::post_type_key( 'book' )     => true,
			Robots::taxonomy_key( 'post_tag' ) => true,
		);

		$this->assertFalse( Inclusion::post_type( 'book' ) );
		$this->assertFalse( PostTypes::may_announce( 'book' ) );
		$this->assertFalse( Inclusion::taxonomy( 'post_tag' ) );
		$this->assertTrue( Inclusion::post_type( 'post' ) );
		$this->assertTrue( Inclusion::taxonomy( 'category' ) );
	}

	/**
	 * Only web addresses are kept as profiles.
	 */
	public function test_profile_addresses(): void {
		$this->assertSame(
			array( 'https://www.linkedin.com/in/example', 'http://example.org/me' ),
			Organization::profile_urls( "https://www.linkedin.com/in/example\nnot a link\njavascript:alert(1)\nhttp://example.org/me\nhttps://www.linkedin.com/in/example" )
		);
		$this->assertSame( array(), Organization::profile_urls( '' ) );
	}

	/**
	 * Contact fields appear only when filled in.
	 */
	public function test_contact_fields(): void {
		$this->assertSame( array(), Organization::contact_fields( array() ) );
		$this->assertSame(
			array(
				'sameAs' => array( 'https://example.org/p' ),
				'email'  => 'hello@example.org',
			),
			Organization::contact_fields(
				array(
					'identity_same_as' => 'https://example.org/p',
					'identity_email'   => 'hello@example.org',
					'identity_phone'   => ' ',
				)
			)
		);
	}
}
