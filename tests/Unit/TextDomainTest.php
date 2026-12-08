<?php
/**
 * Guards the text domain used by every translatable string.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * A string with another text domain is never translated, and nothing else
 * complains about it.
 *
 * @coversNothing
 */
final class TextDomainTest extends TestCase {

	/**
	 * Every translation call in scripts and PHP names this plugin's domain.
	 */
	public function test_all_strings_use_the_plugin_text_domain(): void {
		$root  = dirname( __DIR__, 2 );
		$wrong = array();
		$files = array();

		foreach ( array( 'src', 'assets' ) as $folder ) {
			$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( "{$root}/{$folder}", \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $iterator as $file ) {
				if ( in_array( $file->getExtension(), array( 'php', 'js' ), true ) ) {
					$files[] = $file->getPathname();
				}
			}
		}

		// A translation function whose arguments end in a quoted domain.
		$call = '/\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*(?:\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")\s*,\s*\'([a-z0-9-]+)\'\s*\)/';

		foreach ( $files as $file ) {
			preg_match_all( $call, (string) file_get_contents( $file ), $matches );
			foreach ( $matches[1] as $domain ) {
				if ( 'cyrus-seo-toolkit' !== $domain ) {
					$wrong[] = substr( $file, strlen( $root ) + 1 ) . ": {$domain}";
				}
			}
		}

		$this->assertGreaterThan( 20, count( $files ) );
		$this->assertSame( array(), array_values( array_unique( $wrong ) ) );
	}
}
