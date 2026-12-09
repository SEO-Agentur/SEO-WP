<?php
/**
 * Tests for finding links that point at a redirected address.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Crawl\RedirectedLinks;
use Seooptimierung\Toolkit\Crawl\SlugRedirects;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Crawl\RedirectedLinks
 */
final class RedirectedLinksTest extends TestCase {

	private const HOME = 'https://example.com/';

	/**
	 * @param string $source Source path.
	 * @param string $target Target.
	 * @param int    $type   Status.
	 * @param array<string,mixed> $extra Further keys.
	 * @return array<string,mixed>
	 */
	private function rule( string $source, string $target, int $type = 301, array $extra = array() ): array {
		return array_merge(
			array(
				'source'   => $source,
				'target'   => $target,
				'type'     => $type,
				'active'   => true,
				'is_regex' => false,
				'hits'     => 0,
			),
			$extra
		);
	}

	/**
	 * A plain permanent redirect becomes a pair; relative and absolute
	 * targets both work.
	 */
	public function test_permanent_redirects_become_pairs(): void {
		$pairs = RedirectedLinks::pairs(
			array(
				1 => $this->rule( '/old', '/new/' ),
				2 => $this->rule( '/older', 'https://example.com/newer' ),
			),
			self::HOME
		);

		$this->assertSame( 'https://example.com/new/', $pairs['https://example.com/old/'] );
		$this->assertSame( 'https://example.com/newer/', $pairs['https://example.com/older/'] );
	}

	/**
	 * A chain is followed to its end, so no link points at a middle hop.
	 */
	public function test_chains_end_at_the_last_address(): void {
		$pairs = RedirectedLinks::pairs(
			array(
				1 => $this->rule( '/a', '/b/' ),
				2 => $this->rule( '/b', '/c/' ),
			),
			self::HOME
		);

		$this->assertSame( 'https://example.com/c/', $pairs['https://example.com/a/'] );
		$this->assertSame( 'https://example.com/c/', $pairs['https://example.com/b/'] );
	}

	/**
	 * Temporary redirects, patterns, inactive rules, other sites, gone
	 * statuses and loops are all left out.
	 */
	public function test_what_does_not_qualify(): void {
		$pairs = RedirectedLinks::pairs(
			array(
				1 => $this->rule( '/temp', '/x/', 302 ),
				2 => $this->rule( '^/p/(.+)$', '/q/$1', 301, array( 'is_regex' => true ) ),
				3 => $this->rule( '/off', '/y/', 301, array( 'active' => false ) ),
				4 => $this->rule( '/away', 'https://other.com/z/' ),
				5 => $this->rule( '/gone-end', '/dead/' ),
				6 => $this->rule( '/dead', '', 410 ),
				7 => $this->rule( '/loop-a', '/loop-b/' ),
				8 => $this->rule( '/loop-b', '/loop-a/' ),
				9 => $this->rule( '/', '/home/' ),
			),
			self::HOME
		);

		$this->assertSame( array(), $pairs );
	}

	/**
	 * A target below its own source would be rewritten twice, so it is
	 * skipped.
	 */
	public function test_target_below_source_is_skipped(): void {
		$pairs = RedirectedLinks::pairs( array( 1 => $this->rule( '/shop', '/shop/all/' ) ), self::HOME );

		$this->assertSame( array(), $pairs );
	}

	/**
	 * Applied to content, only the exact address is rewritten and the
	 * slash stays single.
	 */
	public function test_pairs_rewrite_exact_links_only(): void {
		$pairs = RedirectedLinks::pairs( array( 1 => $this->rule( '/old', '/new/' ) ), self::HOME );
		$html  = '<a href="/old/">a</a><a href="https://example.com/old/?x=1">b</a><a href="/old/child/">c</a><a href="/older/">d</a>';

		$out = SlugRedirects::replace_links( $html, $pairs, self::HOME );

		$this->assertStringContainsString( 'href="/new/"', $out );
		$this->assertStringContainsString( 'href="https://example.com/new/?x=1"', $out );
		$this->assertStringContainsString( 'href="/old/child/"', $out );
		$this->assertStringContainsString( 'href="/older/"', $out );
		$this->assertStringNotContainsString( '//"', str_replace( 'https://', '', $out ) );
	}

	/**
	 * A link without the slash is found as well, but never the pages below.
	 */
	public function test_variant_without_slash_is_rewritten(): void {
		$pairs = RedirectedLinks::with_variants( RedirectedLinks::pairs( array( 1 => $this->rule( '/old', '/new/' ) ), self::HOME ) );
		$html  = '<a href="/old">a</a><a href="/old/">b</a><a href="/old/child">c</a><a href="/old?x=1">d</a><a href="/older">e</a>';

		$out = SlugRedirects::replace_links( $html, $pairs, self::HOME, true );

		$this->assertStringContainsString( '<a href="/new/">a</a>', $out );
		$this->assertStringContainsString( '<a href="/new/">b</a>', $out );
		$this->assertStringContainsString( 'href="/old/child"', $out );
		$this->assertStringContainsString( 'href="/new/?x=1"', $out );
		$this->assertStringContainsString( 'href="/older"', $out );
	}

	/**
	 * With addresses that end in no slash, the targets lose theirs.
	 */
	public function test_targets_follow_the_sites_slash_form(): void {
		$pairs = RedirectedLinks::pairs( array( 1 => $this->rule( '/old', '/new/' ) ), self::HOME, false );

		$this->assertSame( 'https://example.com/new', $pairs['https://example.com/old/'] );
	}

	/**
	 * Links in the wrong slash form are corrected only where a page lives,
	 * and files, other sites, queries and fragments are respected.
	 */
	public function test_slash_form_of_links(): void {
		$yes  = static fn ( string $path ): bool => in_array( rtrim( $path, '/' ), array( '/about', '/blog/post' ), true );
		$html = '<a href="/about">a</a> <a href="https://example.com/blog/post?x=1#t">b</a> <a href="//example.com/about">c</a> '
			. '<a href="/missing">d</a> <a href="/file.pdf">e</a> <a href="https://other.com/about">f</a> <a href="/about/">g</a> <a href=\'/about\'>h</a>';

		$out = RedirectedLinks::fix_html( $html, 'example.com', true, $yes );

		$this->assertStringContainsString( 'href="/about/"', $out );
		$this->assertStringContainsString( 'href="https://example.com/blog/post/?x=1#t"', $out );
		$this->assertStringContainsString( 'href="//example.com/about/"', $out );
		$this->assertStringContainsString( "href='/about/'", $out );
		$this->assertStringContainsString( 'href="/missing"', $out );
		$this->assertStringContainsString( 'href="/file.pdf"', $out );
		$this->assertStringContainsString( 'href="https://other.com/about"', $out );

		$back = RedirectedLinks::fix_html( '<a href="/about/">a</a><a href="/">h</a>', 'example.com', false, $yes );
		$this->assertSame( '<a href="/about">a</a><a href="/">h</a>', $back );
	}

	/**
	 * A bare address (a menu custom link) is handled the same way.
	 */
	public function test_bare_menu_address(): void {
		$yes = static fn ( string $path ): bool => true;

		$this->assertSame( 'https://example.com/team/', RedirectedLinks::fix_url( 'https://example.com/team', 'example.com', true, $yes ) );
		$this->assertSame( '#top', RedirectedLinks::fix_url( '#top', 'example.com', true, $yes ) );
		$this->assertSame( 'mailto:a@b.de', RedirectedLinks::fix_url( 'mailto:a@b.de', 'example.com', true, $yes ) );
	}
}
