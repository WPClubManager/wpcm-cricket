<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

add_action( 'add_meta_boxes', 'add_player_cricket_metaboxes' );
add_action( 'wpclubmanager_after_admin_player_save', 'wpcm_cricket_save_player' );

function add_player_cricket_metaboxes() {

	add_meta_box( 'wpclubmanager-player-cricket', __( 'Player Styles', 'wpcm-cricket' ), 'wpcm_cricket_player', 'wpcm_player', 'normal', 'low' );
}

function wpcm_cricket_player( $post ) {

	$bowling = get_post_meta( $post->ID, '_wpcm_cricket_bowling', true );
	$batting = get_post_meta( $post->ID, '_wpcm_cricket_batting', true );

	wpclubmanager_wp_select( array(
		'id'      => '_wpcm_cricket_batting',
		'label'   => __( 'Batting Style', 'wpcm-cricket' ),
		'options' => array( '' => __( 'Not recorded', 'wpcm-cricket' ) ) + wpcm_cricket_batting_styles(),
	) );

	wpclubmanager_wp_select( array(
		'id'      => '_wpcm_cricket_bowling',
		'label'   => __( 'Bowling Style', 'wpcm-cricket' ),
		'options' => wpcm_cricket_bowling_styles(),
	) );
}

function wpcm_cricket_save_player( $post_id ) {
	if ( isset( $_POST['_wpcm_cricket_bowling'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$bowling = sanitize_key( wp_unslash( $_POST['_wpcm_cricket_bowling'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( array_key_exists( $bowling, wpcm_cricket_bowling_styles() ) ) {
			update_post_meta( $post_id, '_wpcm_cricket_bowling', $bowling );
		}
	}

	if ( isset( $_POST['_wpcm_cricket_batting'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$batting = sanitize_key( wp_unslash( $_POST['_wpcm_cricket_batting'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( array_key_exists( $batting, wpcm_cricket_batting_styles() ) ) {
			update_post_meta( $post_id, '_wpcm_cricket_batting', $batting );
		} elseif ( '' === $_POST['_wpcm_cricket_batting'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			delete_post_meta( $post_id, '_wpcm_cricket_batting' );
		}
	}
}

function wpcm_match_details_toss( $post ) {

	wpclubmanager_wp_select( array(
		'id'      => '_wpcm_cricket_match_toss',
		'label'   => __( 'Toss', 'wpcm-cricket' ),
		'options' => array(
			''     => __( 'Not recorded', 'wpcm-cricket' ),
			'home' => __( 'Home team win toss', 'wpcm-cricket' ),
			'away' => __( 'Away team win toss', 'wpcm-cricket' ),
		),
	) );
}
add_action( 'wpclubmanager_admin_match_details', 'wpcm_match_details_toss' );

function wpcm_match_details_toss_save( $post_id ) {
	if ( isset( $_POST['_wpcm_cricket_match_toss'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$toss = sanitize_key( wp_unslash( $_POST['_wpcm_cricket_match_toss'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( in_array( $toss, array( 'home', 'away' ), true ) ) {
			update_post_meta( $post_id, '_wpcm_cricket_match_toss', $toss );
		} elseif ( '' === $_POST['_wpcm_cricket_match_toss'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			delete_post_meta( $post_id, '_wpcm_cricket_match_toss' );
		}
	}
}
add_action( 'wpclubmanager_after_admin_match_save', 'wpcm_match_details_toss_save' );
