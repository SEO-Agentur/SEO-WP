<?php
/**
 * Tests for choosing a bundled translation file.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use Seooptimierung\Toolkit\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Seooptimierung\Toolkit\Plugin
 */
final class TranslationFallbackTest extends TestCase {

	/**
	 * A variant tries its own file first, then the language's main file.
	 */
	public function test_variants_fall_back_to_the_main_file(): void {
		$this->assertSame( array( 'de_AT', 'de_DE' ), Plugin::translation_candidates( 'de_AT' ) );
		$this->assertSame( array( 'nl_BE', 'nl_NL' ), Plugin::translation_candidates( 'nl_BE' ) );
		$this->assertSame( array( 'es_MX', 'es_ES' ), Plugin::translation_candidates( 'es_MX' ) );
	}

	/**
	 * Main locales and languages without a fallback only try themselves.
	 */
	public function test_other_locales_only_try_themselves(): void {
		$this->assertSame( array( 'fr_FR' ), Plugin::translation_candidates( 'fr_FR' ) );
		$this->assertSame( array( 'uk' ), Plugin::translation_candidates( 'uk' ) );
		$this->assertSame( array( 'pt_PT' ), Plugin::translation_candidates( 'pt_PT' ) );
	}
}
