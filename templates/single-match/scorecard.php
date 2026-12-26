<?php
/**
 * Single Match - Lineup
 *
 * @author      ClubPress
 * @package     WPClubManager/Templates
 * @version     1.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

global $post;

$club          = get_default_club();
$home_club     = get_post_meta( $post->ID, 'wpcm_home_club', true );
$played        = get_post_meta( $post->ID, 'wpcm_played', true );
$players       = maybe_unserialize( get_post_meta( $post->ID, 'wpcm_players', true ) );
$batting_stats = wpcm_get_section_stats( 'batting' );
$bowling_stats = wpcm_get_section_stats( 'bowling' );
$subs_not_used = get_post_meta( $post->ID, '_wpcm_match_subs_not_used', true );
$side          = $club == $home_club ? 'home' : 'away';
$runs          = wpcm_cricket_match_total( $post->ID, 'runs', $side );
$extras        = wpcm_cricket_match_total( $post->ID, 'extras', $side );
$wickets       = wpcm_cricket_match_total( $post->ID, 'wickets', $side );
$overs         = wpcm_cricket_match_total( $post->ID, 'overs', $side );
$total_runs    = (float) $runs + (float) $extras;

if ( $played && $players ) {

	if ( array_key_exists( 'lineup', $players ) && is_array( $players['lineup'] ) ) { ?>
					
		<div class="wpcm-match-stats-start">

			<h3><?php echo _e( 'Batting &amp; Fielding', 'wpcm-cricket' ); ?></h3>

			<table class="wpcm-lineup-table">
				<thead>
					<tr>

						<?php if ( get_option( 'wpcm_lineup_show_shirt_numbers' ) == 'yes' ) { ?>

							<th class="shirt-number"></th>

						<?php } ?>

						<th class="name"><?php _e( 'Name', 'wpcm-cricket' ); ?></th>

						<th></th>

						<?php
						$stat_columns = 0;
						foreach ( $batting_stats as $key => $val ) {
							if ( ! in_array( $key, wpcm_exclude_keys() ) && get_option( 'wpcm_show_stats_' . $key ) == 'yes' && get_option( 'wpcm_match_show_stats_' . $key ) == 'yes' ) {
								++$stat_columns;
								?>

								<th class="<?php echo $key; ?>"><?php echo $val; ?></th>
							
								<?php
							}
						}
						?>
						<th><?php _e( 'SR', 'wpcm-cricket' ); ?></th>
					</tr>
				</thead>
				<tbody>
										
					<?php
					$count = 0;
					foreach ( $players['lineup'] as $key => $value ) {
						++$count;

						wpclubmanager_get_template( 'single-match/lineup-row-cricket.php', array(
							'key'           => $key,
							'value'         => $value,
							'section_stats' => $batting_stats,
							'format'        => 'batting',
							'count'         => $count,
						) );
					}
					?>
								
				</tbody>
				<?php
				// The label covers the columns before the stats, less one for the middle cell when no stats are shown.
				$middle_columns = max( 1, $stat_columns );
				$label_columns  = ( get_option( 'wpcm_lineup_show_shirt_numbers' ) === 'yes' ? 3 : 2 ) + $stat_columns - $middle_columns;
				?>
				<tfoot>
					<tr>
						<td colspan="<?php echo esc_attr( (string) $label_columns ); ?>" style="text-align:right">
							<?php esc_html_e( 'Extras:', 'wpcm-cricket' ); ?>
						</td>
						<td colspan="<?php echo esc_attr( (string) $middle_columns ); ?>">&nbsp;</td>
						<td colspan="1">
							<?php echo esc_html( $extras ); ?>
						</td>
					</tr>
					<tr>
						<td colspan="<?php echo esc_attr( (string) $label_columns ); ?>" style="text-align:right">
							<?php esc_html_e( 'Total:', 'wpcm-cricket' ); ?>
						</td>
						<td colspan="<?php echo esc_attr( (string) $middle_columns ); ?>" style="font-weight:normal">
							<?php echo esc_html( sprintf( __( 'for %s wickets', 'wpcm-cricket' ), $wickets ) ); ?> 
							<?php echo esc_html( sprintf( __( '%s overs', 'wpcm-cricket' ), $overs ) ); ?>
						</td>
						<td colspan="1">
							<?php echo esc_html( (string) $total_runs ); ?>
						</td>
					</tr>
				</tfoot>
			</table>

			<h3><?php echo _e( 'Bowling', 'wpcm-cricket' ); ?></h3>

			<table class="wpcm-lineup-table">
				<thead>
					<tr>

						<?php if ( get_option( 'wpcm_lineup_show_shirt_numbers' ) == 'yes' ) { ?>

							<th class="shirt-number"></th>

						<?php } ?>

						<th class="name"><?php _e( 'Name', 'wpcm-cricket' ); ?></th>

						<?php
						foreach ( $bowling_stats as $key => $val ) {
							if ( ! in_array( $key, wpcm_exclude_keys() ) && get_option( 'wpcm_show_stats_' . $key ) == 'yes' && get_option( 'wpcm_match_show_stats_' . $key ) == 'yes' ) {

								if ( $key == 'balls_bowled' ) {
									?>

									<th class="stats <?php echo $key; ?>"><?php _e( 'O', 'wpcm-cricket' ); ?></td>
				
								<?php } else { ?>

									<th class="<?php echo $key; ?>"><?php echo $val; ?></th>
							
									<?php
								}
							}
						}
						?>
						<th><?php _e( 'Econ', 'wpcm-cricket' ); ?></th>
					</tr>
				</thead>
				<tbody>
										
					<?php
					$count = 0;
					foreach ( $players['lineup'] as $key => $value ) {
						++$count;

						if ( isset( $value['balls_bowled'] ) && $value['balls_bowled'] >= '1' ) {

							wpclubmanager_get_template( 'single-match/lineup-row-cricket.php', array(
								'key'           => $key,
								'value'         => $value,
								'section_stats' => $bowling_stats,
								'format'        => 'bowling',
								'count'         => $count,
							) );
						}
					}
					?>
								
				</tbody>
			</table>
		</div>

		<?php
	}
}