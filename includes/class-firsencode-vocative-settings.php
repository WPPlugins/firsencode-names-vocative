<?php
/**
 * Plugin settings.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and saves the plugin options.
 */
final class Firsencode_Vocative_Settings {

	const COLLECT_OPTION = 'firsencode_vocative_collect_names';
	const GREET_OPTION   = 'firsencode_vocative_email_greeting';
	const POLISH_OPTION  = 'firsencode_vocative_polish';
	const POLISH_MODES   = array( 'auto', 'yes', 'no' );

	/**
	 * Whether first names from new orders are added to the dictionary.
	 *
	 * @return bool
	 */
	public static function collect_enabled() {
		return (bool) get_option( self::COLLECT_OPTION );
	}

	/**
	 * Whether WooCommerce customer emails greet in the vocative (on by default).
	 *
	 * @return bool
	 */
	public static function greeting_enabled() {
		return 'no' !== get_option( self::GREET_OPTION, 'yes' );
	}

	/**
	 * Saved Polish mode: auto, yes or no.
	 *
	 * @return string
	 */
	public static function polish_mode() {
		$mode = (string) get_option( self::POLISH_OPTION, 'auto' );

		return in_array( $mode, self::POLISH_MODES, true ) ? $mode : 'auto';
	}

	/**
	 * Whether Latin-script names are declined as Polish.
	 *
	 * "auto" (default) turns Polish on when the site language is Polish.
	 *
	 * @return bool
	 */
	public static function polish_enabled() {
		$mode = self::polish_mode();

		if ( 'auto' === $mode ) {
			return 0 === strpos( (string) get_locale(), 'pl' );
		}

		return 'yes' === $mode;
	}

	/**
	 * Save all settings.
	 *
	 * @param bool   $collect  Collect names from orders.
	 * @param bool   $greeting Greet in the vocative.
	 * @param string $polish   Polish mode.
	 * @return void
	 */
	public static function save( $collect, $greeting, $polish ) {
		update_option( self::COLLECT_OPTION, $collect ? 1 : 0 );
		update_option( self::GREET_OPTION, $greeting ? 'yes' : 'no' );
		update_option( self::POLISH_OPTION, in_array( $polish, self::POLISH_MODES, true ) ? $polish : 'auto' );
	}

	/**
	 * Move settings saved by 1.2.x and older under the old "fc_vocative_" prefix.
	 *
	 * @return void
	 */
	public static function migrate_legacy() {
		$legacy = array(
			'fc_vocative_collect_names'  => self::COLLECT_OPTION,
			'fc_vocative_email_greeting' => self::GREET_OPTION,
		);

		foreach ( $legacy as $old => $new ) {
			$value = get_option( $old, null );

			if ( null !== $value ) {
				if ( null === get_option( $new, null ) ) {
					update_option( $new, $value );
				}
				delete_option( $old );
			}
		}

		delete_option( 'fc_vocative_db_version' );
	}
}
