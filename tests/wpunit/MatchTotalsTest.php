<?php
/**
 * Tests that matches with missing or blank run totals don't break the match page or the head to head.
 */

class MatchTotalsTest extends WPCMcricketTestCase {

	/**
	 * The default club.
	 *
	 * @var int
	 */
	private $club_id;

	/**
	 * The other club.
	 *
	 * @var int
	 */
	private $opponent_id;

	/**
	 * PHP errors raised while running the code under test.
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * The installed core version.
	 *
	 * @var string
	 */
	private $core_version;

	public function _setUp() {
		parent::_setUp();

		$this->core_version = WPCM()->version;
		WPCM()->version     = '2.5.0';
		update_option( 'wpcm_sport', 'cricket' );
		$this->club_id     = self::factory()->post->create( array( 'post_type' => 'wpcm_club' ) );
		$this->opponent_id = self::factory()->post->create( array( 'post_type' => 'wpcm_club' ) );
		update_option( 'wpcm_default_club', $this->club_id );
	}

	public function _tearDown() {
		WPCM()->version = $this->core_version;

		parent::_tearDown();
	}

	/**
	 * @dataProvider sides
	 */
	public function test_imported_match_shows_zero_totals( $side ) {
		$match_id = $this->imported_match( $side );

		$this->assertSame( array( '0', 'for 0 wickets 0 overs', '0' ), $this->scorecard_totals( $match_id ) );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * @dataProvider sides
	 */
	public function test_fixture_without_totals_does_not_crash( $side ) {
		$html = $this->scorecard( $this->match( $side ) );

		$this->assertSame( '', trim( $html ) );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * @dataProvider sides
	 */
	public function test_saved_totals_are_shown( $side ) {
		$match_id = $this->saved_match( $side, array( '200', '12', '7', '48.2' ), array( '150', '9', '10', '50' ) );

		$this->assertSame( array( '12', 'for 7 wickets 48.2 overs', '212' ), $this->scorecard_totals( $match_id ) );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * The edit screen stores a cleared field as an empty string.
	 */
	public function test_blank_totals_show_as_zero() {
		$match_id = $this->saved_match( 'home', array( '200', '', '', '' ), array( '150', '9', '10', '50' ) );

		$this->assertSame( array( '0', 'for 0 wickets 0 overs', '200' ), $this->scorecard_totals( $match_id ) );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * The fields are plain text inputs, so a score can have more than a number in it.
	 */
	public function test_totals_typed_with_text_are_kept() {
		$match_id = $this->saved_match( 'home', array( '200 dec', '12', '7 dec', '48.2' ), array( '150', '9', '10', '50' ) );

		$this->assertSame( array( '12', 'for 7 dec wickets 48.2 overs', '212' ), $this->scorecard_totals( $match_id ) );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * An imported match counts as a draw, as it does in core's wpcm_get_match_outcome().
	 */
	public function test_head_to_head_with_an_imported_match() {
		$outcome = $this->head_to_head(
			array(
				$this->saved_match( 'home', array( '200', '12', '7', '50' ), array( '150', '9', '10', '50' ) ),
				$this->saved_match( 'away', array( '100', '5', '10', '40' ), array( '150', '9', '4', '30' ) ),
				$this->imported_match( 'home' ),
			)
		);

		$this->assertSame(
			array(
				'total'  => 3,
				'wins'   => 1,
				'draws'  => 1,
				'losses' => 1,
			),
			$outcome
		);
		$this->assertSame( array(), $this->errors );
	}

	public function test_head_to_head_with_blank_extras() {
		$outcome = $this->head_to_head(
			array( $this->saved_match( 'away', array( '151', '', '7', '50' ), array( '150', '', '10', '50' ) ) )
		);

		$this->assertSame( 1, $outcome['wins'] );
		$this->assertSame( 0, $outcome['draws'] );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * Only results count, as in core's own head to head.
	 *
	 * @dataProvider matches_without_a_result
	 */
	public function test_head_to_head_skips_matches_without_a_result( array $meta ) {
		$skipped = $this->saved_match( 'home', array( '0', '0', '0', '0' ), array( '0', '0', '0', '0' ) );
		foreach ( $meta as $key => $value ) {
			update_post_meta( $skipped, $key, $value );
		}
		$win = $this->saved_match( 'home', array( '200', '12', '7', '50' ), array( '150', '9', '10', '50' ) );

		$this->assertSame(
			array(
				'total'  => 1,
				'wins'   => 1,
				'draws'  => 0,
				'losses' => 0,
			),
			$this->head_to_head( array( $skipped, $win ) )
		);
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * The flags as core's edit screen and quick edit store them.
	 */
	public function matches_without_a_result() {
		return array(
			'fixture'                     => array( array( 'wpcm_played' => '' ) ),
			'postponed'                   => array(
				array(
					'wpcm_played'     => '',
					'_wpcm_postponed' => '1',
					'_wpcm_walkover'  => '',
				),
			),
			'postponed, marked as played' => array(
				array(
					'_wpcm_postponed' => '1',
					'_wpcm_walkover'  => '',
				),
			),
			'home walkover'               => array(
				array(
					'_wpcm_postponed' => '1',
					'_wpcm_walkover'  => 'home_win',
				),
			),
			'away walkover'               => array(
				array(
					'_wpcm_postponed' => '1',
					'_wpcm_walkover'  => 'away_win',
				),
			),
		);
	}

	/**
	 * A fixture that was never saved on the edit screen has none of the flags.
	 */
	public function test_head_to_head_with_only_a_fixture() {
		$this->assertSame(
			array(
				'total'  => 0,
				'wins'   => 0,
				'draws'  => 0,
				'losses' => 0,
			),
			$this->head_to_head( array( $this->match( 'home' ) ) )
		);
	}

	/**
	 * The edit screen stores the unticked flags as empty strings.
	 */
	public function test_head_to_head_counts_a_real_draw() {
		$match_id = $this->saved_match( 'away', array( '150', '9', '7', '50' ), array( '150', '9', '10', '50' ) );
		update_post_meta( $match_id, '_wpcm_postponed', '' );
		update_post_meta( $match_id, '_wpcm_walkover', '' );

		$outcome = $this->head_to_head( array( $match_id ) );

		$this->assertSame( 1, $outcome['total'] );
		$this->assertSame( 1, $outcome['draws'] );
	}

	/**
	 * Unticking Postponed on the edit screen leaves the walkover stored.
	 */
	public function test_head_to_head_counts_a_walkover_that_was_later_played() {
		$match_id = $this->saved_match( 'home', array( '200', '12', '7', '50' ), array( '150', '9', '10', '50' ) );
		update_post_meta( $match_id, '_wpcm_postponed', '' );
		update_post_meta( $match_id, '_wpcm_walkover', 'home_win' );

		$this->assertSame(
			array(
				'total'  => 1,
				'wins'   => 1,
				'draws'  => 0,
				'losses' => 0,
			),
			$this->head_to_head( array( $match_id ) )
		);
	}

	/**
	 * The dashboard before core 2.5.0 divides by the total, so it can't be 0.
	 *
	 * @dataProvider core_versions_that_divide_by_the_total
	 */
	public function test_head_to_head_total_is_not_zero_on_older_core( $version ) {
		WPCM()->version = $version;
		$match_id       = $this->saved_match( 'home', array( '0', '0', '0', '0' ), array( '0', '0', '0', '0' ) );
		update_post_meta( $match_id, '_wpcm_postponed', '1' );
		update_post_meta( $match_id, '_wpcm_walkover', 'home_win' );

		$this->assertSame(
			array(
				'total'  => 1,
				'wins'   => 0,
				'draws'  => 1,
				'losses' => 0,
			),
			$this->head_to_head( array( $match_id ) )
		);
	}

	/**
	 * 2.4.2 is the last release without the dashboard fix. 2.4.3 was never released, so a build
	 * with that version can't be relied on to have it.
	 */
	public function core_versions_that_divide_by_the_total() {
		return array(
			'2.4.2' => array( '2.4.2' ),
			'2.4.3' => array( '2.4.3' ),
		);
	}

	public function sides() {
		return array(
			'home' => array( 'home' ),
			'away' => array( 'away' ),
		);
	}

	/**
	 * A match with the default club on the given side, and no result.
	 */
	private function match( $side ) {
		$match_id = self::factory()->post->create( array( 'post_type' => 'wpcm_match' ) );
		update_post_meta( $match_id, 'wpcm_home_club', 'home' === $side ? $this->club_id : $this->opponent_id );
		update_post_meta( $match_id, 'wpcm_away_club', 'home' === $side ? $this->opponent_id : $this->club_id );

		return $match_id;
	}

	/**
	 * A played match as core's CSV importer stores it: the result is in wpcm_goals only.
	 */
	private function imported_match( $side ) {
		$match_id = $this->match( $side );
		$goals    = array(
			'total' => array(
				'home' => '200',
				'away' => '150',
			),
		);
		update_post_meta( $match_id, 'wpcm_home_goals', '200' );
		update_post_meta( $match_id, 'wpcm_away_goals', '150' );
		update_post_meta( $match_id, 'wpcm_goals', maybe_serialize( $goals ) );
		update_post_meta( $match_id, 'wpcm_played', 1 );
		$this->add_lineup( $match_id );

		return $match_id;
	}

	/**
	 * A played match as the edit screen stores it. Totals are runs, extras, wickets and overs.
	 */
	private function saved_match( $side, array $club_totals, array $opponent_totals ) {
		$match_id = $this->match( $side );
		update_post_meta( $match_id, 'wpcm_played', '1' );
		foreach ( array( 'runs', 'extras', 'wickets', 'overs' ) as $index => $total ) {
			$value = array(
				'home' => 'home' === $side ? $club_totals[ $index ] : $opponent_totals[ $index ],
				'away' => 'home' === $side ? $opponent_totals[ $index ] : $club_totals[ $index ],
			);
			update_post_meta( $match_id, '_wpcm_match_' . $total, maybe_serialize( $value ) );
		}
		$this->add_lineup( $match_id );

		return $match_id;
	}

	private function add_lineup( $match_id ) {
		$player_id = self::factory()->post->create( array( 'post_type' => 'wpcm_player' ) );
		$players   = array( 'lineup' => array( $player_id => array( 'checked' => '1' ) ) );
		update_post_meta( $match_id, 'wpcm_players', maybe_serialize( $players ) );
	}

	private function scorecard( $match_id ) {
		$GLOBALS['post'] = get_post( $match_id );

		ob_start();
		try {
			$this->collect_errors( 'wpcm_cricket_scoreboard' );
		} finally {
			$html = ob_get_clean();
		}

		return $html;
	}

	/**
	 * The extras, the wickets and overs, and the total from the batting footer.
	 */
	private function scorecard_totals( $match_id ) {
		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $this->scorecard( $match_id ) );
		libxml_clear_errors();
		$xpath = new DOMXPath( $dom );

		return array(
			$xpath->evaluate( 'normalize-space(//tfoot/tr[1]/td[3])' ),
			$xpath->evaluate( 'normalize-space(//tfoot/tr[2]/td[2])' ),
			$xpath->evaluate( 'normalize-space(//tfoot/tr[2]/td[3])' ),
		);
	}

	/**
	 * Count through core's function, which the club page and the dashboard call.
	 */
	private function head_to_head( array $match_ids ) {
		return $this->collect_errors(
			function () use ( $match_ids ) {
				return wpcm_head_to_head_count( array_map( 'get_post', $match_ids ) );
			}
		);
	}

	/**
	 * Run a callback, collecting PHP errors whatever the error level is.
	 */
	private function collect_errors( callable $callback ) {
		$this->errors = array();
		set_error_handler(
			function ( $type, $message ) {
				$this->errors[] = $message;
				return true;
			}
		);
		try {
			return $callback();
		} finally {
			restore_error_handler();
		}
	}
}
