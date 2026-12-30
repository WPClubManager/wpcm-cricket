<?php
/**
 * Tests for a player's batting and bowling styles: the edit screen dropdowns, saving them, and the
 * player page.
 */

class PlayerStylesTest extends WPCMcricketTestCase {

	const BATTING = '_wpcm_cricket_batting';
	const BOWLING = '_wpcm_cricket_bowling';

	/**
	 * The player under test. They have no styles stored.
	 *
	 * @var int
	 */
	private $player_id;

	public function _setUp() {
		parent::_setUp();

		require_once WPCM()->plugin_path() . '/includes/admin/wpcm-meta-box-functions.php';
		require_once WPCM()->plugin_path() . '/includes/admin/post-types/meta-boxes/class-wpcm-meta-box-player-details.php';

		update_option( 'wpcm_sport', 'cricket' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->player_id = self::factory()->post->create( array( 'post_type' => 'wpcm_player' ) );
	}

	public function _tearDown() {
		$_POST                = array();
		$_REQUEST             = array();
		$GLOBALS['thepostid'] = null;

		parent::_tearDown();
	}

	/**
	 * @dataProvider batting_styles
	 */
	public function test_saved_batting_style_is_shown_by_name( $code, $name ) {
		$this->save_edit_screen( array( self::BATTING => $code ) );

		$this->assertSame( $code, get_post_meta( $this->player_id, self::BATTING, true ) );
		$this->assertSame( array( 'Batting Style' => $name ), $this->player_page_rows() );
	}

	public function batting_styles() {
		return array(
			'right-hand' => array( 'right-hand', 'Right-handed' ),
			'left-hand'  => array( 'left-hand', 'Left-handed' ),
		);
	}

	/**
	 * @dataProvider bowling_styles
	 */
	public function test_saved_bowling_style_is_shown_by_name( $code, $name ) {
		$this->save_edit_screen( array( self::BOWLING => $code ) );

		$this->assertSame( $code, get_post_meta( $this->player_id, self::BOWLING, true ) );
		$this->assertSame( array( 'Bowling Style' => $name ), $this->player_page_rows() );
	}

	public function bowling_styles() {
		return array(
			'rf'  => array( 'rf', 'Right-arm fast' ),
			'rfm' => array( 'rfm', 'Right-arm fast medium' ),
			'rmf' => array( 'rmf', 'Right-arm medium fast' ),
			'rm'  => array( 'rm', 'Right-arm medium' ),
			'lf'  => array( 'lf', 'Left-arm fast' ),
			'lfm' => array( 'lfm', 'Left-arm fast medium' ),
			'lmf' => array( 'lmf', 'Left-arm medium fast' ),
			'lm'  => array( 'lm', 'Left-arm medium' ),
			'ob'  => array( 'ob', 'Off break' ),
			'lb'  => array( 'lb', 'Leg break' ),
			'sla' => array( 'sla', 'Slow left-arm orthodox' ),
			'slc' => array( 'slc', 'Slow left-arm chinaman' ),
		);
	}

	public function test_both_styles_are_shown_batting_first() {
		$this->save_edit_screen( array(
			self::BATTING => 'left-hand',
			self::BOWLING => 'ob',
		) );

		$this->assertSame(
			array(
				'Batting Style' => 'Left-handed',
				'Bowling Style' => 'Off break',
			),
			$this->player_page_rows()
		);
	}

	public function test_bowling_style_none_is_saved_but_left_out() {
		$this->save_edit_screen( array(
			self::BATTING => 'right-hand',
			self::BOWLING => 'none',
		) );

		$this->assertSame( 'none', get_post_meta( $this->player_id, self::BOWLING, true ) );
		$this->assertSame( array( 'Batting Style' => 'Right-handed' ), $this->player_page_rows() );
	}

	public function test_player_page_shows_nothing_without_styles() {
		$this->assertSame( '', trim( $this->player_page() ) );
	}

	/**
	 * 1.1.3 and older stored whatever was posted.
	 *
	 * @dataProvider values_that_are_not_a_style
	 */
	public function test_player_page_shows_nothing_for_other_values( $value ) {
		update_post_meta( $this->player_id, self::BATTING, $value );
		update_post_meta( $this->player_id, self::BOWLING, $value );

		$this->assertSame( '', trim( $this->player_page() ) );
	}

	public function values_that_are_not_a_style() {
		return array(
			'empty'   => array( '' ),
			'unknown' => array( 'underarm' ),
			'markup'  => array( '<b>rm</b>' ),
			'array'   => array( array( 'rm' ) ),
		);
	}

	public function test_player_page_shows_translated_names() {
		$this->save_edit_screen( array(
			self::BATTING => 'right-hand',
			self::BOWLING => 'rm',
		) );

		$translate = function ( $translation, $text, $domain ) {
			return 'wpcm-cricket' === $domain ? 'fr <' . $text . '>' : $translation;
		};
		add_filter( 'gettext', $translate, 10, 3 );
		$html = $this->player_page();
		remove_filter( 'gettext', $translate, 10 );

		$this->assertStringContainsString( 'fr &lt;Right-handed&gt;', $html );
		$this->assertStringContainsString( 'fr &lt;Right-arm medium&gt;', $html );
	}

	/**
	 * Opening a player and clicking Update posts whatever the browser has selected in each dropdown.
	 */
	public function test_updating_a_player_without_a_batting_style_does_not_give_them_one() {
		$this->save_edit_screen( array(
			'wpcm_number' => '7',
			self::BATTING => $this->submitted_value( self::BATTING ),
			self::BOWLING => $this->submitted_value( self::BOWLING ),
		) );

		$this->assertSame( '7', get_post_meta( $this->player_id, 'wpcm_number', true ) );
		$this->assertFalse( metadata_exists( 'post', $this->player_id, self::BATTING ) );
		$this->assertSame( array(), $this->player_page_rows() );
	}

	/**
	 * @dataProvider batting_styles
	 */
	public function test_updating_a_player_keeps_their_batting_style( $code ) {
		update_post_meta( $this->player_id, self::BATTING, $code );

		$this->save_edit_screen( array( self::BATTING => $this->submitted_value( self::BATTING ) ) );

		$this->assertSame( $code, get_post_meta( $this->player_id, self::BATTING, true ) );
	}

	public function test_batting_style_can_be_cleared() {
		$this->save_edit_screen( array(
			self::BATTING => 'left-hand',
			self::BOWLING => 'lmf',
		) );
		$this->save_edit_screen( array(
			self::BATTING => '',
			self::BOWLING => 'lmf',
		) );

		$this->assertFalse( metadata_exists( 'post', $this->player_id, self::BATTING ) );
		$this->assertSame( array( 'Bowling Style' => 'Left-arm medium fast' ), $this->player_page_rows() );
	}

	public function test_only_batting_style_offers_not_recorded() {
		$batting = $this->dropdown( self::BATTING );

		$this->assertSame( array( '', 'right-hand', 'left-hand' ), array_keys( $batting['options'] ) );
		$this->assertSame( 'Not recorded', $batting['options'][''] );
		$this->assertSame( '', $batting['selected'] );
		$this->assertArrayNotHasKey( '', $this->dropdown( self::BOWLING )['options'] );
	}

	/**
	 * Every choice on the edit screen has to save and stay selected. The player page shows the same name,
	 * apart from Not recorded and None, which it leaves out.
	 */
	public function test_every_dropdown_choice_saves_and_matches_the_player_page() {
		$rows = array(
			self::BATTING => 'Batting Style',
			self::BOWLING => 'Bowling Style',
		);
		foreach ( $rows as $key => $heading ) {
			$options = $this->dropdown( $key )['options'];
			$this->assertNotEmpty( $options );

			foreach ( $options as $code => $name ) {
				$this->save_edit_screen( array( $key => $code ) );

				$this->assertSame( $code, get_post_meta( $this->player_id, $key, true ) );
				$this->assertSame( $code, $this->dropdown( $key )['selected'] );

				$shown = $this->player_page_rows();
				$this->assertSame( in_array( $code, array( '', 'none' ), true ) ? null : $name, isset( $shown[ $heading ] ) ? $shown[ $heading ] : null );
			}
		}
	}

	/**
	 * @dataProvider requests_that_keep_the_styles
	 */
	public function test_other_requests_keep_the_styles( array $fields ) {
		update_post_meta( $this->player_id, self::BATTING, 'left-hand' );
		update_post_meta( $this->player_id, self::BOWLING, 'lmf' );

		$this->save_edit_screen( $fields );

		$this->assertSame( 'left-hand', get_post_meta( $this->player_id, self::BATTING, true ) );
		$this->assertSame( 'lmf', get_post_meta( $this->player_id, self::BOWLING, true ) );
	}

	public function requests_that_keep_the_styles() {
		$requests = array( 'fields missing' => array( array() ) );
		$requests['empty bowling style'] = array( array( self::BOWLING => '' ) );
		foreach ( array(
			'unknown value' => 'underarm',
			'array'         => array( 'rm' ),
		) as $name => $value ) {
			$requests[ $name ] = array(
				array(
					self::BATTING => $value,
					self::BOWLING => $value,
				),
			);
		}

		return $requests;
	}

	private function player_page() {
		$GLOBALS['post'] = get_post( $this->player_id );

		ob_start();
		wpcm_cricket_player_styles_display();

		return ob_get_clean();
	}

	/**
	 * The rows on the player page, as heading => value.
	 */
	private function player_page_rows() {
		$rows = array();
		foreach ( $this->parse( $this->player_page() )->getElementsByTagName( 'tr' ) as $row ) {
			$heading          = trim( $row->getElementsByTagName( 'th' )->item( 0 )->textContent );
			$rows[ $heading ] = trim( $row->getElementsByTagName( 'td' )->item( 0 )->textContent );
		}

		return $rows;
	}

	/**
	 * Save through core's Player Details box, which runs the hook the addon saves on.
	 */
	private function save_edit_screen( array $fields ) {
		$fields['wpclubmanager_meta_nonce'] = wp_create_nonce( 'wpclubmanager_save_data' );
		$_POST                              = wp_slash( $fields );
		$_REQUEST                           = $_POST;

		WPCM_Meta_Box_Player_Details::save( $this->player_id, get_post( $this->player_id ) );
	}

	/**
	 * A dropdown on the edit screen: its options as value => label, and the selected value.
	 */
	private function dropdown( $key ) {
		$GLOBALS['post']      = get_post( $this->player_id );
		$GLOBALS['thepostid'] = null;

		ob_start();
		wpcm_cricket_player( get_post( $this->player_id ) );
		$select = $this->parse( ob_get_clean() )->getElementById( $key );

		$options  = array();
		$selected = null;
		foreach ( $select->getElementsByTagName( 'option' ) as $option ) {
			$options[ $option->getAttribute( 'value' ) ] = $option->textContent;
			if ( $option->hasAttribute( 'selected' ) ) {
				$selected = $option->getAttribute( 'value' );
			}
		}

		return array(
			'options'  => $options,
			'selected' => $selected,
		);
	}

	/**
	 * What a browser posts for a dropdown nobody touched: the selected option, or else the first one.
	 */
	private function submitted_value( $key ) {
		$dropdown = $this->dropdown( $key );

		return null === $dropdown['selected'] ? (string) array_key_first( $dropdown['options'] ) : $dropdown['selected'];
	}

	private function parse( $html ) {
		$dom = new DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();

		return $dom;
	}
}
