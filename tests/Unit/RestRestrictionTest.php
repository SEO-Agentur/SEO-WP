<?php
/**
 * Locking the REST API has to leave room for the routes a site genuinely
 * needs open.
 *
 * @package Seooptimierung\Toolkit
 */

declare(strict_types=1);

namespace Seooptimierung\Toolkit\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Seooptimierung\Toolkit\Performance\Optimizations;

/**
 * Unit tests.
 *
 * "Restrict the REST API to logged-in users" is blanket by design, and the
 * field's own help text tells the owner to exempt the routes that need to stay
 * open — while the code offered no way to do it. A hint pointing at a lever
 * that does not exist is worse than no hint: the owner reads it, believes the
 * escape hatch is somewhere on the page, and goes looking.
 *
 * What breaks under the lock is never a visitor's browser. It is the
 * server-to-server callbacks that authenticate with a secret of their own and
 * were never going to carry a WordPress session: the Stripe connection
 * handshake, which fails with "the platform could not confirm that this request
 * came from the site itself", and the slim-hreflang manifest the companion
 * plugin syncs between sites. Both fail silently, far away from this checkbox.
 *
 * @covers \Seooptimierung\Toolkit\Performance\Optimizations
 */
final class RestRestrictionTest extends TestCase {

	/**
	 * Starts every test from a locked API, nobody logged in, no exemptions.
	 */
	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['seo_wp_test_options']   = array( 'seo_wp_settings' => array( 'restrict_rest_api' => true ) );
		$GLOBALS['seo_wp_test_logged_in'] = false;
		$GLOBALS['seo_wp_test_filters']   = array();

		unset( $GLOBALS['wp'] );
	}

	/**
	 * Leaves no global behind for the next test to inherit.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['seo_wp_test_options'], $GLOBALS['seo_wp_test_logged_in'], $GLOBALS['seo_wp_test_filters'], $GLOBALS['wp'] );

		parent::tearDown();
	}

	/**
	 * Puts a route on the exemption list.
	 *
	 * @param string $list Textarea contents, one prefix per line.
	 */
	private function exempt( string $list ): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_settings']['rest_exempt_routes'] = $list;
	}

	/**
	 * Says which route the current request is for.
	 *
	 * @param string $route REST route, as WordPress parses it out of the URL.
	 */
	private function requesting( string $route ): void {
		$GLOBALS['wp']             = new \stdClass();
		$GLOBALS['wp']->query_vars = array( 'rest_route' => $route );
	}

	/**
	 * Runs the filter the way WordPress runs it: nothing errored yet.
	 *
	 * @return mixed
	 */
	private function authenticate() {
		return ( new Optimizations() )->maybe_restrict_rest_api( null );
	}

	/**
	 * Source of a shipped file.
	 *
	 * @param string $path Path below the plugin root.
	 *
	 * @return string
	 */
	private function source( string $path ): string {
		$file = dirname( __DIR__, 2 ) . '/' . $path;

		$this->assertFileExists( $file, $path . ' has moved; this test is measuring nothing.' );

		return (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local source file.
	}

	/**
	 * An exempted route answers even though the API is locked.
	 *
	 * The failure this prevents: the reported one. Connecting Stripe on a site
	 * with this box ticked fails every time, because wopcart.com fetches a
	 * one-time challenge from the site to prove the request came from there, and
	 * gets 401 with the toolkit's own error code — a route explicitly declared
	 * public by the plugin that owns it, refused before it is ever reached.
	 */
	public function test_an_exempted_route_answers_while_the_api_is_locked(): void {
		$this->exempt( "wopcart/v1/connect\n" );
		$this->requesting( '/wopcart/v1/connect/challenge/abc' );

		$this->assertNull(
			$this->authenticate(),
			'An exempted route is still refused, so a server-to-server callback that can never carry a login stays broken with no way out.'
		);
	}

	/**
	 * Everything outside the list is still refused.
	 *
	 * An exemption field is only worth having if the lock it punches through
	 * still holds everywhere else.
	 */
	public function test_a_route_outside_the_list_is_still_refused(): void {
		$this->exempt( "wopcart/v1/connect\n" );
		$this->requesting( '/wp/v2/users' );

		$result = $this->authenticate();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'seo_wp_rest_not_logged_in', $result->get_error_code() );
	}

	/**
	 * A blank line does not exempt the whole API.
	 *
	 * The failure this prevents: every textarea collects stray blank lines, and
	 * an empty prefix is a prefix of every route there is. Trailing whitespace
	 * in this box would quietly turn the lock off while the checkbox stayed
	 * ticked — the worst possible outcome for a security setting, because the
	 * screen goes on saying the API is restricted.
	 *
	 * Two independent things stop it: blank lines are dropped when the list is
	 * built, and an empty prefix matches no route anyway because matching is on
	 * whole segments. Measured: removing either one alone leaves this test —
	 * and the whole suite — green, so neither looks load-bearing until both are
	 * gone. Don't take one out because it seems redundant.
	 */
	public function test_a_blank_line_does_not_exempt_everything(): void {
		$this->exempt( "\n   \n\nwopcart/v1/connect\n\n" );
		$this->requesting( '/wp/v2/users' );

		$this->assertInstanceOf(
			\WP_Error::class,
			$this->authenticate(),
			'A blank line in the exemption box opens the entire REST API while the checkbox still claims it is locked.'
		);
	}

	/**
	 * A prefix matches whole path segments, not any route that starts with
	 * the same letters.
	 *
	 * The failure this prevents: exempting `wopcart/v1/connect` also exempting
	 * a future `wopcart/v1/connections` that lists the merchant's accounts. A
	 * substring match on a security boundary hands out access nobody granted.
	 */
	public function test_a_prefix_matches_whole_segments_only(): void {
		$this->exempt( 'wopcart/v1/connect' );
		$this->requesting( '/wopcart/v1/connections' );

		$this->assertInstanceOf(
			\WP_Error::class,
			$this->authenticate(),
			'The exemption matched a longer route name that merely starts the same way.'
		);
	}

	/**
	 * The route named exactly is exempt, not only what sits below it.
	 */
	public function test_the_named_route_itself_is_exempt(): void {
		$this->exempt( 'slim-hreflang/v1/manifest' );
		$this->requesting( '/slim-hreflang/v1/manifest' );

		$this->assertNull( $this->authenticate() );
	}

	/**
	 * Slashes around a line are forgiven.
	 *
	 * People copy routes out of a URL bar, a readme or an error message, and
	 * each of those spells the same route differently.
	 */
	public function test_the_list_forgives_how_a_route_was_pasted(): void {
		foreach ( array( '/wopcart/v1/connect', 'wopcart/v1/connect/', '  /wopcart/v1/connect/  ' ) as $pasted ) {
			$this->exempt( $pasted );
			$this->requesting( '/wopcart/v1/connect/events' );

			$this->assertNull( $this->authenticate(), sprintf( 'Pasted as "%s", the route is not recognised.', $pasted ) );
		}
	}

	/**
	 * With the box unticked, the list changes nothing.
	 *
	 * An exemption is permission to pass a lock, never permission of its own.
	 */
	public function test_the_list_grants_nothing_while_the_lock_is_off(): void {
		$GLOBALS['seo_wp_test_options']['seo_wp_settings']['restrict_rest_api'] = false;
		$this->exempt( 'wp/v2/users' );
		$this->requesting( '/wp/v2/users' );

		$this->assertNull( $this->authenticate() );
	}

	/**
	 * An error another filter already returned is still returned.
	 *
	 * Exempting a route says "this plugin has no objection", not "let this
	 * request through whatever else decided".
	 */
	public function test_an_exemption_does_not_overrule_another_plugin(): void {
		$this->exempt( 'wopcart/v1/connect' );
		$this->requesting( '/wopcart/v1/connect/events' );

		$theirs = new \WP_Error( 'someone_elses_refusal', 'No.', array( 'status' => 403 ) );

		$this->assertSame( $theirs, ( new Optimizations() )->maybe_restrict_rest_api( $theirs ) );
	}

	/**
	 * A plugin can exempt its own route without the owner typing it.
	 *
	 * The companion plugin named in the help text knows its own route; making
	 * it ask the site owner to retype it is how the sync stays broken.
	 */
	public function test_a_plugin_can_add_its_own_route(): void {
		$GLOBALS['seo_wp_test_filters']['seo_wp_rest_exempt_routes'] = array(
			static function ( array $routes ): array {
				$routes[] = 'slim-hreflang/v1/manifest';

				return $routes;
			},
		);

		$this->requesting( '/slim-hreflang/v1/manifest' );

		$this->assertNull( $this->authenticate() );
	}

	/**
	 * A logged-in request is untouched, list or no list.
	 */
	public function test_a_logged_in_request_is_untouched(): void {
		$GLOBALS['seo_wp_test_logged_in'] = true;
		$this->requesting( '/wp/v2/users' );

		$this->assertNull( $this->authenticate() );
	}

	/**
	 * A request whose route cannot be read is refused, not waved through.
	 *
	 * WordPress has parsed the route into the `rest_route` query var long
	 * before this filter runs, so in practice it is always there. If it ever
	 * is not, the only safe reading of "I don't know which route this is" is
	 * no — an exemption decided on a route nobody could name is an exemption
	 * granted to everything.
	 */
	public function test_a_request_whose_route_cannot_be_read_is_refused(): void {
		$this->exempt( 'wopcart/v1/connect' );

		$this->assertInstanceOf(
			\WP_Error::class,
			$this->authenticate(),
			'A request with no readable route slipped past the lock.'
		);
	}

	/**
	 * The help text points at the field that now exists.
	 *
	 * The failure this prevents: the original wording told owners to "exempt
	 * that route yourself" with nothing on the page to exempt it with. If the
	 * field is ever removed, the sentence has to go with it.
	 */
	public function test_the_help_text_and_the_field_agree(): void {
		$source = $this->source( 'src/Admin/Settings.php' );

		$this->assertStringNotContainsString(
			'unless you exempt that route yourself',
			$source,
			'The help text still sends the owner looking for a lever that does not exist.'
		);

		$this->assertStringContainsString(
			"'rest_exempt_routes'",
			$source,
			'The exemption field is not on the settings screen, so only code can exempt a route.'
		);
	}

	/**
	 * Saving the Cleanup page keeps what was typed into the box.
	 *
	 * The failure this prevents: a textarea that is rendered but never
	 * sanitised is dropped on save, so the owner types the route, presses Save,
	 * is told the settings were saved, and finds the box empty.
	 */
	public function test_saving_keeps_the_list(): void {
		$source = $this->source( 'src/Admin/Settings.php' );

		$this->assertMatchesRegularExpression(
			'/rest_exempt_routes.{0,200}sanitize_textarea_field/s',
			$source,
			'Nothing sanitises the exemption box, so saving the page throws away what was typed into it.'
		);
	}
}
