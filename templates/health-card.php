<?php
/**
 * Maintenance GENIUS — Carte « Dernière vérification avant/après »
 *
 * Affiche en permanence le résultat de la dernière comparaison des pages clés
 * (prise à l'activation, rejouée à la sortie de maintenance). Le contenu est
 * aussi mis à jour en direct par admin.js (mgRefreshHealthCard).
 *
 * @package Maintenance_GENIUS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mgenius_hc_result   = MGENIUS_Healthcheck::get_last_result();
$mgenius_hc_status   = isset( $mgenius_hc_result['status'] ) ? (string) $mgenius_hc_result['status'] : '';
$mgenius_hc_labels   = array(
	'ok'          => __( 'All key pages respond as before', '1001web-maintenance-launch-pages' ),
	'warn'        => __( 'Some pages look different', '1001web-maintenance-launch-pages' ),
	'fail'        => __( 'Something broke', '1001web-maintenance-launch-pages' ),
	'unverified'  => __( 'Could not be checked from the server', '1001web-maintenance-launch-pages' ),
	'unavailable' => __( 'No comparison available', '1001web-maintenance-launch-pages' ),
);
$mgenius_hc_baseline = get_option( MGENIUS_Healthcheck::BASELINE_OPTION, array() );
$mgenius_hc_can_run  = ! empty( $mgenius_hc_baseline['usable'] ) && empty( $settings['maintenance_enabled'] );
?>
<div class="mg-health-card is-<?php echo esc_attr( $mgenius_hc_status ? $mgenius_hc_status : 'none' ); ?>" id="mg-health-card">
	<div class="mg-health-card-head">
		<h3 class="mg-health-card-title">🩺 <?php esc_html_e( 'Last update check', '1001web-maintenance-launch-pages' ); ?></h3>
		<span class="mg-health-card-date" id="mg-health-card-date"><?php
		if ( ! empty( $mgenius_hc_result['verified_at'] ) ) {
			echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $mgenius_hc_result['verified_at'] ) );
		}
		?></span>
	</div>
	<p class="mg-health-card-verdict" id="mg-health-card-verdict"><?php
	$mgenius_hc_pending = MGENIUS_Healthcheck::baseline_summary();
	if ( ! empty( $settings['maintenance_enabled'] ) && ! $mgenius_hc_status && ! empty( $mgenius_hc_pending['message'] ) ) {
		echo esc_html( $mgenius_hc_pending['message'] );
	} elseif ( $mgenius_hc_status && isset( $mgenius_hc_labels[ $mgenius_hc_status ] ) ) {
		echo '<strong>' . esc_html( $mgenius_hc_labels[ $mgenius_hc_status ] ) . '</strong> — ' . esc_html( isset( $mgenius_hc_result['message'] ) ? $mgenius_hc_result['message'] : '' );
	} else {
		esc_html_e( 'No check yet. Switch maintenance on before an update and off afterwards: your key pages are compared automatically.', '1001web-maintenance-launch-pages' );
	}
	?></p>
	<?php
	// v2.9.181 — message enregistré dans une autre langue (avant la 2.9.181 : présumé anglais).
	$mgenius_hc_locale = ! empty( $mgenius_hc_result['locale'] ) ? (string) $mgenius_hc_result['locale'] : '';
	$mgenius_hc_other  = $mgenius_hc_status && ( '' !== $mgenius_hc_locale ? $mgenius_hc_locale !== get_user_locale() : 0 !== strpos( get_user_locale(), 'en' ) );
	if ( $mgenius_hc_other ) :
		?>
	<p class="mg-health-card-lang" id="mg-health-card-lang">ℹ️ <?php esc_html_e( 'This result was recorded in another language. Check again to see it in your language.', '1001web-maintenance-launch-pages' ); ?></p>
	<?php endif; ?>
	<ul class="mg-health-card-list" id="mg-health-card-list">
		<?php
		if ( ! empty( $mgenius_hc_result['checks'] ) && is_array( $mgenius_hc_result['checks'] ) ) :
			foreach ( $mgenius_hc_result['checks'] as $mgenius_hc_check ) :
				$mgenius_hc_cs = isset( $mgenius_hc_check['status'] ) ? (string) $mgenius_hc_check['status'] : 'ok';
				?>
				<li class="is-<?php echo esc_attr( $mgenius_hc_cs ); ?>">
					<span class="mg-health-card-url"><?php echo esc_html( isset( $mgenius_hc_check['url'] ) ? $mgenius_hc_check['url'] : '' ); ?></span>
					<span class="mg-health-card-note"><?php echo esc_html( ! empty( $mgenius_hc_check['note'] ) ? $mgenius_hc_check['note'] : ( 'ok' === $mgenius_hc_cs ? __( 'Same as before', '1001web-maintenance-launch-pages' ) : '' ) ); ?></span>
				</li>
				<?php
			endforeach;
		endif;
		?>
	</ul>
	<div class="mg-health-card-actions">
		<button type="button" class="mg-btn mg-btn-sm mg-btn-secondary" id="mg-health-recheck"<?php if ( ! $mgenius_hc_can_run ) { echo ' hidden'; } ?>><?php esc_html_e( 'Check again', '1001web-maintenance-launch-pages' ); ?></button>
	</div>
</div>
