<?php
/**
 * Opprydding når PeakMaps blir slettet fra WordPress (Slett-knappen i plugin-listen).
 *
 * Vi fjerner plugin-innstillinger og cache, men lar topp-tabellen stå igjen med vilje,
 * slik at importerte toppdata blir bevart om pluginet blir installert på nytt.
 */

// Kjør bare når WordPress faktisk avinstallerer pluginet.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// 1) Plugin-innstillinger.
delete_option( 'peakmaps_kart_defaults' );
delete_option( 'peakmaps_ex_labels' );
delete_option( 'peakmaps_license' );

// 2) Cache-transients.
delete_transient( 'peakmaps_nb_collation' );
delete_transient( 'peakmaps_filter_options' );
delete_transient( 'peakmaps_token_lists' );

// GPX-cache: transients med prefiks peakmaps_gpx_ (både verdi og timeout).
$peakmaps_like_value   = $wpdb->esc_like( '_transient_peakmaps_gpx_' ) . '%';
$peakmaps_like_timeout = $wpdb->esc_like( '_transient_timeout_peakmaps_gpx_' ) . '%';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time cleanup during plugin uninstall; there is no WP API to bulk-delete transients by a LIKE pattern, and this runs only once, never during normal operation.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$peakmaps_like_value,
		$peakmaps_like_timeout
	)
);

/*
 * MERK: Topp-tabellen ({$wpdb->prefix}peakmaps_peaks) blir IKKE slettet, så dataene dine
 * er trygge ved ny installasjon. Vil du fjerne ALT (også toppdataene), fjern kommentaren:
 *
 * $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}peakmaps_peaks" );
 */
