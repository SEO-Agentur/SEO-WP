<?php
/**
 * Tests for placeholder output and for private content types.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Sitemaps\Inclusion;
use Seooptimierung\Toolkit\Support\PostTypes;
use Seooptimierung\Toolkit\Templates\Renderer;
use Seooptimierung\Toolkit\Templates\Tokens;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Templates\Tokens
 * @covers \Seooptimierung\Toolkit\Support\PostTypes
 * @covers \Seooptimierung\Toolkit\Sitemaps\Inclusion
 */
final class PlaceholderAndPrivateTypeTest extends TestCase {

	/**
	 * Resets the in-memory options store.
	 */
	protected function setUp(): void {
		parent::setUp();
		$GLOBALS['seo_wp_test_options'] = array( 'seo_wp_settings' => array() );
	}

	/**
	 * Rank Math and Yoast names are filled with what they mean.
	 */
	public function test_other_plugins_placeholders_are_filled_in(): void {
		$values = array(
			'year'             => '2026',
			'focuskw'          => 'seo agentur',
			'primary_category' => 'Ratgeber',
			'sep'              => '|',
		);

		$this->assertSame( 'seo agentur 2026 | Ratgeber', Renderer::render( '%focuskw% %currentyear% %sep% %primary_category%', $values, '|' ) );
		$this->assertSame( 'seo agentur 2026', Renderer::render( '%%focuskw%% %%currentyear%%', $values, '|' ) );
	}

	/**
	 * An unknown placeholder disappears instead of being printed.
	 */
	public function test_unknown_placeholders_are_removed(): void {
		$this->assertSame( 'Preise', Renderer::render( 'Preise %sep% %customfield(price)% %wc_price%', array( 'sep' => '-' ), '-' ) );
	}

	/**
	 * Percent signs in ordinary text stay.
	 */
	public function test_ordinary_percent_signs_survive(): void {
		$text = '100% sicher, bis zu 50% sparen';

		$this->assertSame( $text, Tokens::normalize( $text ) );
	}

	/**
	 * Placeholders survive the round trip through the settings fields.
	 */
	public function test_new_placeholders_can_be_edited_in_the_settings(): void {
		$stored = Tokens::from_ui( '%title% %primary_category% %focuskw% %year%' );

		$this->assertSame( '{title} {primary_category} {focuskw} {year}', $stored );
		$this->assertSame( '%title% %primary_category% %focuskw% %year%', Tokens::to_ui( $stored ) );
	}

	/**
	 * Invoices, quotes and orders count as private; normal content does not.
	 */
	public function test_recognises_private_post_types(): void {
		foreach ( array( 'wpi_invoice', 'wpi_quote', 'shop_order', 'invoices', 'edd-payment' ) as $private ) {
			$this->assertTrue( PostTypes::is_private( $private ), $private );
		}
		foreach ( array( 'post', 'page', 'wopcart_product', 'bookings_page_guide', 'portfolio', 'recorder' ) as $public ) {
			$this->assertFalse( PostTypes::is_private( $public ), $public );
		}
	}

	/**
	 * Private types start outside the sitemap until switched on.
	 */
	public function test_private_types_start_switched_off(): void {
		$this->assertFalse( Inclusion::post_type( 'wpi_invoice' ) );
		$this->assertFalse( PostTypes::may_announce( 'wpi_invoice' ) );
		$this->assertTrue( Inclusion::post_type( 'post' ) );

		$GLOBALS['seo_wp_test_options']['seo_wp_settings'] = array( 'sitemap_include_wpi_invoice' => true );

		$this->assertTrue( Inclusion::post_type( 'wpi_invoice' ) );
		$this->assertTrue( PostTypes::may_announce( 'wpi_invoice' ) );
	}
}
