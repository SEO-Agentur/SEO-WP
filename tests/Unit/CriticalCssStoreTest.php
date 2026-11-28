<?php
/**
 * Tests for the per-template critical CSS storage.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Support\CriticalCssStore;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Support\CriticalCssStore
 */
final class CriticalCssStoreTest extends TestCase {

	/**
	 * Resets the in-memory options store before each test.
	 */
	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['seo_wp_test_options'] = array();
	}

	/**
	 * Classic theme files are keyed relative to the theme they come from.
	 */
	public function test_template_key_for_theme_files(): void {
		$this->assertSame( 'theme:single.php', CriticalCssStore::template_key( '', '/www/wp-content/themes/child/single.php', '/www/wp-content/themes/child', '/www/wp-content/themes/parent', 'www/wp-content/themes/child/single.php' ) );
		$this->assertSame( 'parent:page-templates/landing.php', CriticalCssStore::template_key( '', '/www/wp-content/themes/parent/page-templates/landing.php', '/www/wp-content/themes/child', '/www/wp-content/themes/parent', 'www/wp-content/themes/parent/page-templates/landing.php' ) );
		$this->assertSame( 'plugin:woocommerce/templates/archive-product.php', CriticalCssStore::template_key( '', '/www/wp-content/plugins/woocommerce/templates/archive-product.php', '/www/wp-content/themes/child', '/www/wp-content/themes/parent', 'woocommerce/templates/archive-product.php' ) );
		$this->assertSame( 'other:template-canvas.php', CriticalCssStore::template_key( '', '/www/wp-includes/template-canvas.php', '/www/wp-content/themes/child', '/www/wp-content/themes/parent', 'www/wp-includes/template-canvas.php' ) );
	}

	/**
	 * Block themes are keyed by their template id.
	 */
	public function test_template_key_for_block_templates(): void {
		$this->assertSame( 'block:twentytwentyfive//single', CriticalCssStore::template_key( 'twentytwentyfive//single', '/www/wp-includes/template-canvas.php', '/a', '/a', 'www/wp-includes/template-canvas.php' ) );
	}

	/**
	 * Keys lose anything outside the allowed characters and never contain "..".
	 */
	public function test_clean_key(): void {
		$this->assertSame( 'theme:single.phpscript', CriticalCssStore::clean_key( 'theme:single.php<script>' ) );
		$this->assertSame( 'theme:abc', CriticalCssStore::clean_key( "theme:a b\"c" ) );
		$this->assertSame( '', CriticalCssStore::clean_key( 'theme:../../wp-config.php' ) );
	}

	/**
	 * CSS cannot end the style element and is refused above the size limit.
	 */
	public function test_clean_css(): void {
		$this->assertSame( 'a{color:red}<\/style><script>', CriticalCssStore::clean_css( ' a{color:red}</STYLE><script> ' ) );
		$this->assertSame( '', CriticalCssStore::clean_css( str_repeat( 'a', CriticalCssStore::MAX_BYTES + 1 ) ) );
	}

	/**
	 * Selector lines lose braces and semicolons; child combinators stay.
	 */
	public function test_clean_force(): void {
		$this->assertSame( ".menu > li\n.slider", CriticalCssStore::clean_force( ".menu > li\n\n.slider{}\n.menu > li;" ) );
	}

	/**
	 * Stored CSS is used only while switched on and generated for the
	 * current theme version.
	 */
	public function test_usable_css_respects_state_and_theme(): void {
		CriticalCssStore::save( 'theme:single.php', 'a{}', 'https://example.com/post/', 'child@1.0', 100 );
		$templates = CriticalCssStore::all()['templates'];

		$this->assertSame( 'a{}', CriticalCssStore::usable_css( $templates, 'theme:single.php', 'child@1.0' ) );
		$this->assertSame( '', CriticalCssStore::usable_css( $templates, 'theme:single.php', 'child@1.1' ) );
		$this->assertSame( '', CriticalCssStore::usable_css( $templates, 'theme:page.php', 'child@1.0' ) );

		CriticalCssStore::set_enabled( 'theme:single.php', false );
		$this->assertSame( '', CriticalCssStore::usable_css( CriticalCssStore::all()['templates'], 'theme:single.php', 'child@1.0' ) );

		CriticalCssStore::delete( 'theme:single.php' );
		$this->assertSame( array(), CriticalCssStore::all()['templates'] );
	}
}
