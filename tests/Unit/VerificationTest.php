<?php
/**
 * Tests for reading a verification code out of pasted input.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Crawl\Verification;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Crawl\Verification
 */
final class VerificationTest extends TestCase {

	/**
	 * A bare code is kept, a whole meta tag (as the consoles hand it out)
	 * is reduced to its content value.
	 */
	public function test_extracts_the_code_from_a_pasted_meta_tag(): void {
		$this->assertSame( 'abc123', Verification::extract_code( ' abc123 ' ) );
		$this->assertSame( 'abc-123_XYZ', Verification::extract_code( '<meta name="google-site-verification" content="abc-123_XYZ" />' ) );
		$this->assertSame( 'A1B2', Verification::extract_code( "<meta name='msvalidate.01' content='A1B2'>" ) );
		$this->assertSame( '', Verification::extract_code( '' ) );
	}

	/**
	 * Every service with a field of its own prints the tag name its
	 * console asks for.
	 */
	public function test_knows_the_meta_names_of_all_services(): void {
		$names = Verification::meta_names();

		$this->assertSame( 'google-site-verification', $names['verification_google'] );
		$this->assertSame( 'msvalidate.01', $names['verification_bing'] );
		$this->assertSame( 'p:domain_verify', $names['verification_pinterest'] );
		$this->assertSame( 'ahrefs-site-verification', $names['verification_ahrefs'] );
		$this->assertSame( 'facebook-domain-verification', $names['verification_facebook'] );
		$this->assertSame( 'naver-site-verification', $names['verification_naver'] );
		$this->assertSame( 'seznam-wmt', $names['verification_seznam'] );
		$this->assertContains( 'verification_ahrefs', Verification::settings_keys() );
	}

	/**
	 * The free field takes any number of meta tags, in either quote style,
	 * with name or property, and keeps each name once.
	 */
	public function test_parses_several_meta_tags_from_the_free_field(): void {
		$raw = "<meta name=\"cj-verify\" content=\"abc123\" />\n<meta property='fb:app_id' content='42'>\n<meta name=\"cj-verify\" content=\"newer\">";

		$this->assertSame(
			array(
				array(
					'attr'    => 'name',
					'name'    => 'cj-verify',
					'content' => 'newer',
				),
				array(
					'attr'    => 'property',
					'name'    => 'fb:app_id',
					'content' => '42',
				),
			),
			Verification::parse_meta_tags( $raw )
		);
	}

	/**
	 * Anything that is not a plain verification tag is dropped, so the
	 * field cannot be used to put scripts or other markup into the head.
	 */
	public function test_drops_everything_but_plain_meta_tags(): void {
		$raw = '<script>alert(1)</script>'
			. '<meta http-equiv="refresh" content="0;url=https://evil.example/" />'
			. '<meta charset="utf-8">'
			. '<meta name="ok-tag" content="fine" />'
			. '<meta name="bad name" content="x" />'
			. '<meta name="no-content" />'
			. '<meta name="empty" content="" />'
			. '<meta name="x" content="<b onclick=1>text</b>" />'
			. '<link rel="stylesheet" href="https://evil.example/a.css">';

		$tags = Verification::parse_meta_tags( $raw );

		// The tag with raw markup inside its value is rejected as a whole.
		$this->assertSame( array( 'ok-tag' ), array_column( $tags, 'name' ) );

		// Markup that arrives entity-encoded is reduced to its text.
		$encoded = Verification::parse_meta_tags( '<meta name="x" content="&lt;b onclick=1&gt;text&lt;/b&gt;" />' );
		$this->assertSame( 'text', $encoded[0]['content'] );
	}

	/**
	 * What is stored is exactly the clean tags, one per line, with quotes
	 * and angle brackets in the values escaped.
	 */
	public function test_cleaned_tags_are_one_escaped_tag_per_line(): void {
		$this->assertSame(
			"<meta name=\"a-b\" content=\"1&quot;2\" />\n<meta property=\"og:x\" content=\"y\" />",
			Verification::clean_meta_tags( "junk <meta name='a-b' content='1&quot;2'> <meta property=\"og:x\" content=\"y\"> <script>x</script>" )
		);
		$this->assertSame( '', Verification::clean_meta_tags( 'no tags here' ) );
		$this->assertSame( '', Verification::clean_meta_tags( '' ) );
	}

	/**
	 * Input that is far too long or contains control characters is
	 * rejected or flattened rather than stored.
	 */
	public function test_rejects_overlong_values_and_flattens_control_characters(): void {
		$long = '<meta name="long" content="' . str_repeat( 'a', 501 ) . '" />';
		$this->assertSame( array(), Verification::parse_meta_tags( $long ) );

		$tags = Verification::parse_meta_tags( "<meta name=\"ctl\" content=\"a\x01b\" />" );
		$this->assertSame( 'a b', $tags[0]['content'] );
	}
}
