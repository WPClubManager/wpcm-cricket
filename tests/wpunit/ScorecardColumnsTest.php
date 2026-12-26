<?php
/**
 * Tests that the figures on the match scorecard sit under their own headings.
 */

class ScorecardColumnsTest extends WPCMcricketTestCase {

	const BATTING = '(//table)[1]';
	const BOWLING = '(//table)[2]';

	/**
	 * PHP errors raised while rendering.
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * The last scorecard rendered.
	 *
	 * @var string
	 */
	private $html = '';

	public function _setUp() {
		parent::_setUp();

		update_option( 'wpcm_sport', 'cricket' );
		update_option( 'wpcm_lineup_show_shirt_numbers', 'no' );
		// Innings is off, so the batting table has the nine columns its footer is laid out for.
		update_option( 'wpcm_show_stats_innings', 'no' );
		foreach ( array( 'runs', 'balls', 'fours', 'sixes', 'catches', 'stumpings', 'balls_bowled', 'maidens', 'runs_against', 'wickets' ) as $stat ) {
			update_option( 'wpcm_show_stats_' . $stat, 'yes' );
			update_option( 'wpcm_match_show_stats_' . $stat, 'yes' );
		}
	}

	/**
	 * The edit screen only posts the enabled stats, so one turned on later isn't stored.
	 */
	public function test_bowling_stat_turned_on_after_saving() {
		$stats = $this->edit_screen_stats();
		unset( $stats['maidens'] );

		$xpath = $this->render( array( $stats ) );

		$this->assertSame(
			array(
				'name'         => 'Player 1',
				'balls_bowled' => '4',
				'maidens'      => '0',
				'runs_against' => '18',
				'wickets'      => '2',
				'last'         => '4.5',
			),
			$this->row_by_heading( $xpath, self::BOWLING )
		);
		$this->assertSame( array(), $this->errors );
	}

	public function test_batting_stat_turned_on_after_saving() {
		$stats = $this->edit_screen_stats();
		unset( $stats['runs'] );

		$row = $this->row_by_heading( $this->render( array( $stats ) ), self::BATTING );

		$this->assertSame( '0', $row['runs'] );
		$this->assertSame( '40', $row['balls'] );
		$this->assertSame( '1', $row['stumpings'] );
		$this->assertSame( '0.0', $row['last'] );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * The CSV importer stores no dismissal, and only as many stats as the file has.
	 */
	public function test_import_with_fewer_figures_than_stats() {
		$xpath = $this->render(
			array(
				array(
					'checked'      => '1',
					'runs'         => '50',
					'balls'        => '40',
					'fours'        => '3',
					'sixes'        => '2',
					'catches'      => '0',
					'stumpings'    => '0',
					'balls_bowled' => '24',
				),
			)
		);

		$batting = $this->row_by_heading( $xpath, self::BATTING );
		$this->assertSame( '50', $batting['runs'] );
		$this->assertSame( '125', $batting['last'] );

		$this->assertSame(
			array(
				'name'         => 'Player 1',
				'balls_bowled' => '4',
				'maidens'      => '0',
				'runs_against' => '0',
				'wickets'      => '0',
				'last'         => '0.0',
			),
			$this->row_by_heading( $xpath, self::BOWLING )
		);
		$this->assertSame( array(), $this->errors );
	}

	public function test_import_with_names_only() {
		$xpath = $this->render( array( array( 'checked' => '1' ) ) );

		$batting = $this->row_by_heading( $xpath, self::BATTING );
		$this->assertSame( '0', $batting['runs'] );
		$this->assertSame( '0', $batting['stumpings'] );
		$this->assertSame( '0.0', $batting['last'] );
		$this->assertSame( 0, $xpath->query( self::BOWLING . '/tbody/tr' )->length );
		$this->assertSame( array(), $this->errors );
	}

	public function test_blank_stats_show_as_zero() {
		$stats            = $this->edit_screen_stats();
		$stats['maidens'] = '';
		$stats['runs']    = '';

		$xpath = $this->render( array( $stats ) );

		$this->assertSame( '0', $this->row_by_heading( $xpath, self::BATTING )['runs'] );
		$this->assertSame( '0', $this->row_by_heading( $xpath, self::BOWLING )['maidens'] );
	}

	public function test_stored_stat_turned_off_later_is_not_shown() {
		update_option( 'wpcm_match_show_stats_maidens', 'no' );

		$row = $this->row_by_heading( $this->render( array( $this->edit_screen_stats() ) ), self::BOWLING );

		$this->assertSame( array( 'name', 'balls_bowled', 'runs_against', 'wickets', 'last' ), array_keys( $row ) );
		$this->assertSame( '18', $row['runs_against'] );
	}

	/**
	 * The number is the place in the lineup, so a bowler has the same one in both tables.
	 */
	public function test_shirt_numbers_have_their_own_column() {
		update_option( 'wpcm_lineup_show_shirt_numbers', 'yes' );
		$did_not_bowl                 = $this->edit_screen_stats();
		$did_not_bowl['balls_bowled'] = '0';

		$xpath = $this->render( array( $did_not_bowl, $this->edit_screen_stats() ) );

		$batting = $this->row_by_heading( $xpath, self::BATTING, 2 );
		$this->assertSame( '2', $batting['shirt-number'] );
		$this->assertSame( 'Player 2', $batting['name'] );
		$this->assertSame( '50', $batting['runs'] );

		$bowling = $this->row_by_heading( $xpath, self::BOWLING );
		$this->assertSame( '2', $bowling['shirt-number'] );
		$this->assertSame( 'Player 2', $bowling['name'] );
		$this->assertSame( '18', $bowling['runs_against'] );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * @dataProvider shirt_number_settings
	 */
	public function test_batting_footer_is_as_wide_as_the_table( $setting, $label_colspan ) {
		update_option( 'wpcm_lineup_show_shirt_numbers', $setting );

		$xpath   = $this->render( array( $this->edit_screen_stats() ) );
		$columns = $xpath->query( self::BATTING . '/thead/tr/th' )->length;

		foreach ( array( 1, 2 ) as $row ) {
			$cells = self::BATTING . "/tfoot/tr[$row]/td";
			$this->assertSame( $label_colspan, $xpath->evaluate( "string({$cells}[1]/@colspan)" ) );
			$this->assertSame( (float) $columns, $xpath->evaluate( "sum({$cells}/@colspan)" ) );
		}
	}

	public function shirt_number_settings() {
		return array(
			'off' => array( 'no', '2' ),
			'on'  => array( 'yes', '3' ),
		);
	}

	/**
	 * @dataProvider batting_stat_settings
	 */
	public function test_batting_footer_fits_the_batting_stats_that_are_on( array $stats, $shirt_numbers ) {
		update_option( 'wpcm_lineup_show_shirt_numbers', $shirt_numbers );
		foreach ( array( 'innings', 'runs', 'balls', 'fours', 'sixes', 'catches', 'stumpings' ) as $stat ) {
			update_option( 'wpcm_show_stats_' . $stat, 'yes' );
			update_option( 'wpcm_match_show_stats_' . $stat, in_array( $stat, $stats, true ) ? 'yes' : 'no' );
		}

		$xpath   = $this->render( array( $this->edit_screen_stats() ) );
		$columns = $xpath->query( self::BATTING . '/thead/tr/th' )->length;

		foreach ( array( 1, 2 ) as $row ) {
			$cells = self::BATTING . "/tfoot/tr[$row]/td";
			$this->assertSame( 3, $xpath->query( $cells )->length );
			$this->assertSame( 0, $xpath->query( $cells . '[@colspan < 1]' )->length );
			$this->assertSame( (float) $columns, $xpath->evaluate( "sum({$cells}/@colspan)" ) );
			$this->assertSame( '1', $xpath->evaluate( "string({$cells}[3]/@colspan)" ) );
		}
	}

	public function batting_stat_settings() {
		$all = array( 'innings', 'runs', 'balls', 'fours', 'sixes', 'catches', 'stumpings' );

		return array(
			'all seven'                => array( $all, 'no' ),
			'all seven, shirt numbers' => array( $all, 'yes' ),
			'two'                      => array( array( 'runs', 'balls' ), 'no' ),
			'one, shirt numbers'       => array( array( 'runs' ), 'yes' ),
			'none'                     => array( array(), 'no' ),
			'none, shirt numbers'      => array( array(), 'yes' ),
		);
	}

	public function test_batting_footer_cells_are_closed() {
		$this->render( array( $this->edit_screen_stats() ) );

		preg_match( '#<tfoot>.*</tfoot>#s', $this->html, $footer );

		$this->assertSame( 6, substr_count( $footer[0], '<td' ) );
		$this->assertSame( 6, substr_count( $footer[0], '</td>' ) );
	}

	public function test_batting_footer_is_translated() {
		$translate = function ( $translation, $text, $domain ) {
			return 'wpcm-cricket' === $domain ? 'xx ' . $text : $translation;
		};
		add_filter( 'gettext', $translate, 10, 3 );
		$xpath = $this->render( array( $this->edit_screen_stats() ) );
		remove_filter( 'gettext', $translate, 10 );

		$this->assertSame( 'xx Extras:', $this->footer_cell( $xpath, 1, 1 ) );
		$this->assertSame( 'xx Total:', $this->footer_cell( $xpath, 2, 1 ) );
		$this->assertSame( 'xx for 0 wickets xx 0 overs', $this->footer_cell( $xpath, 2, 2 ) );
	}

	/**
	 * A theme's own copy of scorecard.php has the heading, but doesn't pass the count.
	 */
	public function test_row_keeps_its_columns_when_the_theme_passes_no_count() {
		update_option( 'wpcm_lineup_show_shirt_numbers', 'yes' );
		$this->render( array( $this->edit_screen_stats() ) );
		$player_id = self::factory()->post->create( array( 'post_type' => 'wpcm_player' ) );

		$html = $this->capture(
			function () use ( $player_id ) {
				wpclubmanager_get_template(
					'single-match/lineup-row-cricket.php',
					array(
						'key'           => $player_id,
						'value'         => $this->edit_screen_stats(),
						'section_stats' => wpcm_get_section_stats( 'bowling' ),
						'format'        => 'bowling',
					)
				);
			}
		);

		$cells = $this->xpath( '<table>' . $html . '</table>' )->query( '//tr/*' );
		$this->assertSame( 7, $cells->length );
		$this->assertSame( 'shirt-number', $cells->item( 0 )->getAttribute( 'class' ) );
		$this->assertSame( '', trim( $cells->item( 0 )->textContent ) );
		$this->assertSame( array(), $this->errors );
	}

	/**
	 * A player's figures as the match edit screen stores them.
	 */
	private function edit_screen_stats() {
		return array(
			'checked'      => '1',
			'out'          => '1',
			'runs'         => '50',
			'balls'        => '40',
			'fours'        => '3',
			'sixes'        => '2',
			'catches'      => '0',
			'stumpings'    => '1',
			'balls_bowled' => '24',
			'maidens'      => '1',
			'runs_against' => '18',
			'wickets'      => '2',
		);
	}

	/**
	 * Save a played match with these players and render its scorecard.
	 */
	private function render( array $players ) {
		$club_id  = self::factory()->post->create( array( 'post_type' => 'wpcm_club' ) );
		$match_id = self::factory()->post->create( array( 'post_type' => 'wpcm_match' ) );
		$lineup   = array();
		foreach ( $players as $index => $stats ) {
			$player_id            = self::factory()->post->create(
				array(
					'post_type'  => 'wpcm_player',
					'post_title' => 'Player ' . ( $index + 1 ),
				)
			);
			$lineup[ $player_id ] = $stats;
		}

		update_option( 'wpcm_default_club', $club_id );
		update_post_meta( $match_id, 'wpcm_home_club', $club_id );
		update_post_meta( $match_id, 'wpcm_played', '1' );
		update_post_meta( $match_id, 'wpcm_players', maybe_serialize( array( 'lineup' => $lineup ) ) );
		foreach ( array( 'runs', 'extras', 'wickets', 'overs' ) as $total ) {
			update_post_meta(
				$match_id,
				'_wpcm_match_' . $total,
				maybe_serialize(
					array(
						'home' => '0',
						'away' => '0',
					)
				)
			);
		}

		$GLOBALS['post'] = get_post( $match_id );

		$this->html = $this->capture( 'wpcm_cricket_scoreboard' );

		return $this->xpath( $this->html );
	}

	/**
	 * The text of a batting footer cell, with whitespace collapsed.
	 */
	private function footer_cell( DOMXPath $xpath, $row, $cell ) {
		return $xpath->evaluate( 'normalize-space(' . self::BATTING . "/tfoot/tr[$row]/td[$cell])" );
	}

	/**
	 * Get the output of a callback, collecting PHP errors whatever the error level is.
	 */
	private function capture( callable $callback ) {
		$this->errors = array();
		set_error_handler(
			function ( $type, $message ) {
				$this->errors[] = $message;
				return true;
			}
		);
		ob_start();
		try {
			$callback();
		} finally {
			$html = ob_get_clean();
			restore_error_handler();
		}

		return $html;
	}

	private function xpath( $html ) {
		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();

		return new DOMXPath( $dom );
	}

	/**
	 * A player's cells, keyed by the class of the heading above each one.
	 *
	 * The dismissal heading has no class. The last column is the strike rate or the economy.
	 */
	private function row_by_heading( DOMXPath $xpath, $table, $row = 1 ) {
		$headings = array();
		foreach ( $xpath->query( $table . '/thead/tr/th' ) as $heading ) {
			$headings[] = trim( str_replace( 'stats ', '', $heading->getAttribute( 'class' ) ) );
		}
		$headings[ count( $headings ) - 1 ] = 'last';

		$cells = array();
		foreach ( $xpath->query( $table . "/tbody/tr[$row]/*" ) as $cell ) {
			$cells[] = trim( $cell->textContent );
		}
		$this->assertCount( count( $headings ), $cells, 'Each heading should have one cell.' );

		return array_combine( $headings, $cells );
	}
}
