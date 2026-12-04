<?php
/**
 * Runs when the plugin is deleted from Plugins → Installed Plugins.
 *
 * Sign-ups and plugin content are kept unless the site owner opts in by
 * defining BBN_DELETE_DATA as true in wp-config.php, so a reinstall never
 * loses the mailing list by accident.
 *
 * @package BBN_Site
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'BBN_DELETE_DATA' ) || ! BBN_DELETE_DATA ) {
	return;
}

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}bbn_signups" );

foreach ( array( 'bbn_initiative', 'bbn_campaign', 'bbn_key_date', 'bbn_resource' ) as $bbn_type ) {
	$bbn_ids = get_posts(
		array(
			'post_type'   => $bbn_type,
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $bbn_ids as $bbn_id ) {
		wp_delete_post( $bbn_id, true );
	}
}

delete_option( 'bbn_settings' );
delete_option( 'bbn_home' );
delete_option( 'bbn_db_version' );
delete_post_meta_by_key( '_bbn_last_reviewed' );
delete_post_meta_by_key( '_bbn_description' );
delete_post_meta_by_key( '_bbn_starter_id' );
