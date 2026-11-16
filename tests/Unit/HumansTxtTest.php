<?php
/**
 * Tests for the text of /humans.txt.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Crawl\HumansTxt;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Crawl\HumansTxt
 */
final class HumansTxtTest extends TestCase {

	/**
	 * The owner's text is output as written (line endings normalised,
	 * surrounding blank lines removed), without anything added.
	 */
	public function test_custom_text_is_used_as_written(): void {
		$text = "\r\n/* TEAM */\r\nName: Jane Doe\r\nRole: Editor\r\n\r\n";

		$this->assertSame( "/* TEAM */\nName: Jane Doe\nRole: Editor\n", HumansTxt::body( $text, array( 'name' => 'Ignored' ) ) );
	}

	/**
	 * With no text, only facts about the site are listed.
	 */
	public function test_empty_text_yields_a_block_of_site_facts(): void {
		$site = array(
			'name'     => 'My  Site',
			'url'      => 'https://example.com/',
			'language' => 'de-DE',
			'updated'  => '2026/11/16',
		);

		$this->assertSame(
			"/* SITE */\nName: My Site\nURL: https://example.com/\nLanguage: de-DE\nLast update: 2026/11/16\n",
			HumansTxt::body( '  ', $site )
		);
	}

	/**
	 * Facts that are unknown are left out rather than printed empty, and
	 * no team section is ever invented.
	 */
	public function test_missing_facts_are_omitted_and_no_team_is_invented(): void {
		$body = HumansTxt::body( '', array( 'name' => 'Only Name', 'url' => '', 'updated' => '' ) );

		$this->assertSame( "/* SITE */\nName: Only Name\n", $body );
		$this->assertStringNotContainsString( 'TEAM', $body );
	}
}
