<?php
/**
 * Removes tables, options and cron events when the plugin is deleted.
 *
 * @package WPIntegrations\PipedriveConnector
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Both editions share this data. Bail on an installed Pro copy, not just an
 * active one: a bulk delete can remove this plugin while Pro is momentarily
 * deactivated, taking Pro's tokens and integrations with it.
 */
$wpi_pdrv_pro = 'wpintegrations-connector-for-pipedrive-pro/wpintegrations-connector-for-pipedrive-pro.php';

$wpi_pdrv_active = (array) get_option( 'active_plugins', array() );
$wpi_pdrv_shared = in_array( $wpi_pdrv_pro, $wpi_pdrv_active, true )
	|| ( is_multisite() && array_key_exists( $wpi_pdrv_pro, (array) get_site_option( 'active_sitewide_plugins', array() ) ) )
	|| file_exists( WP_PLUGIN_DIR . '/' . $wpi_pdrv_pro );

if ( $wpi_pdrv_shared ) {
	return;
}

global $wpdb;

// Plugin tables. Names are constants, not user input.
foreach ( array( 'wpi_pdrv_flows', 'wpi_pdrv_logs', 'wpi_pdrv_jobs' ) as $wpi_pdrv_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup of plugin-owned tables.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $wpi_pdrv_table ) );
}

// Options.
delete_option( 'wpi_pdrv_settings' );
delete_option( 'wpi_pdrv_version' );
delete_option( 'wpi_pdrv_migrations' );
delete_option( 'wpi_pdrv_recent_shapes' );
delete_option( 'wpi_pdrv_review_dismissed' );

// Transients: each form plugin's scan cache, plus any API cache swept by
// prefix (keyed by a hash of the API token).
foreach ( array( 'elementor', 'cf7', 'wpforms', 'fluentform', 'gravityforms', 'forminator', 'ninjaforms', 'formidable' ) as $wpi_pdrv_trigger ) {
	delete_transient( 'wpi_pdrv_' . $wpi_pdrv_trigger . '_forms' );
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '\_transient\_wpi\_pdrv\_api\_%'
	    OR option_name LIKE '\_transient\_timeout\_wpi\_pdrv\_api\_%'"
);

// Cron events.
wp_clear_scheduled_hook( 'wpi_pdrv_queue_tick' );
wp_clear_scheduled_hook( 'wpi_pdrv_daily_purge' );
