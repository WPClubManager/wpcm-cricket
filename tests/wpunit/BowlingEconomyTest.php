<?php
/**
 * Tests for the Econ column on the match scorecard.
 */

class BowlingEconomyTest extends WPCMcricketTestCase {

	public function _setUp() {
		parent::_setUp();

		update_option( 'wpcm_sport', 'cricket' );
		foreach ( array( 'balls_bowled', 'maidens', 'runs_against', 'wickets' ) as $stat ) {
			update_option( 'wpcm_show_stats_' . $stat, 'yes' );
			update_option( 'wpcm_match_show_stats_' . $stat, 'yes' );
		}
	}

	/**
	 * Balls, runs, overs shown and economy shown.
	 */
	public function bowling_figures() {
		return array(
			'3.3 overs'            => array( '21', '20', '3.3', '5.7' ),
			'7.3 overs'            => array( '45', '30', '7.3', '4' ),
			'less than an over'    => array( '5', '6', '0.5', '7.2' ),
			'one ball'             => array( '1', '4', '0.1', '24' ),
			'one whole over'       => array( '6', '7', '1', '7' ),
			'whole overs'          => array( '24', '18', '4', '4.5' ),
			'whole overs, rounded' => array( '60', '43', '10', '4.3' ),
			'no runs, part over'   => array( '21', '0', '3.3', '0.0' ),
			'runs left blank'      => array( '21', '', '3.3', '0.0' ),
		);
	}

	/**
	 * The match edit screen posts every enabled stat, and stores them as strings.
	 *
	 * @dataProvider bowling_figures
	 */
	public function test_economy_for_lineup_saved_on_edit_screen( $balls, $runs, $overs, $economy ) {
		$row = $this->render_bowling_row(
			array(
				'checked'      => '1',
				'out'          => '0',
				'runs'         => '0',
				'balls'        => '0',
				'balls_bowled' => $balls,
				'maidens'      => '0',
				'runs_against' => $runs,
				'wickets'      => '2',
			)
		);

		$this->assertSame( $overs, $row['overs'] );
		$this->assertSame( $economy, $row['economy'] );
	}

	/**
	 * The CSV importer stores strings too, but no dismissal, and only the stats in the file.
	 *
	 * @dataProvider bowling_figures
	 */
	public function test_economy_for_imported_lineup( $balls, $runs, $overs, $economy ) {
		$row = $this->render_bowling_row(
			array(
				'checked'      => '1',
				'runs'         => '0',
				'balls'        => '0',
				'balls_bowled' => $balls,
				'runs_against' => $runs,
			)
		);

		$this->assertSame( $overs, $row['overs'] );
		$this->assertSame( $economy, $row['economy'] );
	}

	/**
	 * Save a played match with one bowler, render its scorecard and read the bowler's row.
	 */
	private function render_bowling_row( array $stats ) {
		$club_id   = self::factory()->post->create( array( 'post_type' => 'wpcm_club' ) );
		$player_id = self::factory()->post->create( array( 'post_type' => 'wpcm_player' ) );
		$match_id  = self::factory()->post->create( array( 'post_type' => 'wpcm_match' ) );

		update_option( 'wpcm_default_club', $club_id );
		update_post_meta( $match_id, 'wpcm_home_club', $club_id );
		update_post_meta( $match_id, 'wpcm_played', '1' );
		update_post_meta( $match_id, 'wpcm_players', maybe_serialize( array( 'lineup' => array( $player_id => $stats ) ) ) );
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
		ob_start();
		wpcm_cricket_scoreboard();
		$html = ob_get_clean();

		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		$xpath = new DOMXPath( $dom );
		$rows  = $xpath->query( '(//table)[2]/tbody/tr' );
		$this->assertSame( 1, $rows->length, 'The bowling table should list the bowler.' );

		return array(
			'overs'   => trim( $xpath->evaluate( 'string(td[contains(@class, "balls_bowled")])', $rows->item( 0 ) ) ),
			'economy' => trim( $xpath->evaluate( 'string(td[last()])', $rows->item( 0 ) ) ),
		);
	}
}
