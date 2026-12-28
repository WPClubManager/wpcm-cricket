<?php
/**
 * Tests for the match toss: the edit screen dropdown, saving it, and the line on the match page.
 */

class MatchTossTest extends WPCMcricketTestCase {

	const META_KEY = '_wpcm_cricket_match_toss';

	/**
	 * The match under test. It has no toss stored.
	 *
	 * @var int
	 */
	private $match_id;

	public function _setUp() {
		parent::_setUp();

		require_once WPCM()->plugin_path() . '/includes/admin/wpcm-meta-box-functions.php';
		require_once WPCM()->plugin_path() . '/includes/admin/post-types/meta-boxes/class-wpcm-meta-box-match-details.php';

		update_option( 'wpcm_sport', 'cricket' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->match_id = self::factory()->post->create( array( 'post_type' => 'wpcm_match' ) );
	}

	public function _tearDown() {
		$_POST                = array();
		$_REQUEST             = array();
		$GLOBALS['thepostid'] = null;

		parent::_tearDown();
	}

	public function test_match_page_shows_nothing_without_a_toss() {
		$this->assertSame( '', trim( $this->match_page_toss() ) );
	}

	/**
	 * 1.1.3 and older stored whatever was posted.
	 *
	 * @dataProvider values_that_are_not_a_toss
	 */
	public function test_match_page_shows_nothing_for_other_values( $value ) {
		update_post_meta( $this->match_id, self::META_KEY, $value );

		$this->assertSame( '', trim( $this->match_page_toss() ) );
	}

	public function values_that_are_not_a_toss() {
		return array(
			'empty'   => array( '' ),
			'unknown' => array( 'draw' ),
		);
	}

	/**
	 * @dataProvider tosses
	 */
	public function test_saved_toss_is_shown_and_stays_selected( $toss, $label ) {
		$this->save_edit_screen( array( self::META_KEY => $toss ) );

		$this->assertSame( $toss, get_post_meta( $this->match_id, self::META_KEY, true ) );
		$this->assertSame( $label, trim( wp_strip_all_tags( $this->match_page_toss() ) ) );
		$this->assertSame( $toss, $this->dropdown_value() );
	}

	public function tosses() {
		return array(
			'home' => array( 'home', 'Home team win toss' ),
			'away' => array( 'away', 'Away team win toss' ),
		);
	}

	public function test_saving_without_touching_the_dropdown_records_no_toss() {
		$this->save_edit_screen( array( self::META_KEY => $this->dropdown_value() ) );

		$this->assertFalse( metadata_exists( 'post', $this->match_id, self::META_KEY ) );
	}

	/**
	 * Chosen leaves options with no text out of its list, so the option needs a label to be picked again.
	 */
	public function test_no_toss_option_has_a_label() {
		$options = $this->dropdown_options();

		$this->assertSame( array( '', 'home', 'away' ), array_keys( $options ) );
		$this->assertSame( 'Not recorded', $options[''] );
	}

	/**
	 * @dataProvider tosses
	 */
	public function test_choosing_not_recorded_removes_the_toss( $toss ) {
		update_post_meta( $this->match_id, self::META_KEY, $toss );

		$this->save_edit_screen( array( self::META_KEY => '' ) );

		$this->assertFalse( metadata_exists( 'post', $this->match_id, self::META_KEY ) );
	}

	/**
	 * Only the empty option clears the toss, not a missing field or a value that isn't in the dropdown.
	 *
	 * @dataProvider requests_that_keep_the_toss
	 */
	public function test_other_requests_keep_the_toss( array $fields ) {
		update_post_meta( $this->match_id, self::META_KEY, 'away' );

		$this->save_edit_screen( $fields );

		$this->assertSame( 'away', get_post_meta( $this->match_id, self::META_KEY, true ) );
	}

	public function requests_that_keep_the_toss() {
		return array(
			'field missing' => array( array() ),
			'unknown value' => array( array( self::META_KEY => 'draw' ) ),
			'only symbols'  => array( array( self::META_KEY => '!!' ) ),
			'array'         => array( array( self::META_KEY => array( 'home' ) ) ),
		);
	}

	private function match_page_toss() {
		$GLOBALS['post'] = get_post( $this->match_id );

		ob_start();
		wpcm_cricket_toss_display();

		return ob_get_clean();
	}

	/**
	 * Save through core's Match Details box, which runs the hook the addon saves on.
	 */
	private function save_edit_screen( array $fields ) {
		$fields['wpclubmanager_meta_nonce'] = wp_create_nonce( 'wpclubmanager_save_data' );
		$_POST                              = wp_slash( $fields );
		$_REQUEST                           = $_POST;

		WPCM_Meta_Box_Match_Details::save( $this->match_id, get_post( $this->match_id ) );
	}

	/**
	 * The options in the edit screen's dropdown, as value => label.
	 */
	private function dropdown_options() {
		$options = array();
		foreach ( $this->dropdown()->getElementsByTagName( 'option' ) as $option ) {
			$options[ $option->getAttribute( 'value' ) ] = $option->textContent;
		}

		return $options;
	}

	/**
	 * What a browser submits: the selected option, or the first one when none is selected.
	 */
	private function dropdown_value() {
		$options = $this->dropdown()->getElementsByTagName( 'option' );
		foreach ( $options as $option ) {
			if ( $option->hasAttribute( 'selected' ) ) {
				return $option->getAttribute( 'value' );
			}
		}

		return $options->item( 0 )->getAttribute( 'value' );
	}

	private function dropdown() {
		$GLOBALS['post']      = get_post( $this->match_id );
		$GLOBALS['thepostid'] = null;

		ob_start();
		wpcm_match_details_toss( $this->match_id );
		$html = ob_get_clean();

		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();

		return $dom->getElementById( self::META_KEY );
	}
}
