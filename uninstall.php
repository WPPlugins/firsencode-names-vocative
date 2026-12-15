<?php
/**
 * Remove the dictionary table and options.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Plugin's own table.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}firsencode_vocative_names" );

delete_option( 'firsencode_vocative_db_version' );
delete_option( 'firsencode_vocative_collect_names' );
delete_option( 'firsencode_vocative_email_greeting' );
delete_option( 'firsencode_vocative_polish' );

// Options saved by 1.2.x and older.
delete_option( 'fc_vocative_db_version' );
delete_option( 'fc_vocative_collect_names' );
delete_option( 'fc_vocative_email_greeting' );
