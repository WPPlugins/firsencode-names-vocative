<?php
/**
 * Main plugin class: wiring, install/upgrade and the vocative lookup.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin entry point. The class name, instance()->get_vocative() and
 * firsencode_get_vocative() are a public API used by other Firsencode plugins
 * (Cart Reminder, WayforPay Subscriptions emails).
 */
final class Firsencode_Vocative {

	const VERSION    = '1.4.0';
	const DB_VERSION = '3';
	const DB_OPTION  = 'firsencode_vocative_db_version';
	const PAGE_SLUG  = 'firsencode-names-vocative';

	// Kept for code written against 1.3.x.
	const COLLECT_OPTION = Firsencode_Vocative_Settings::COLLECT_OPTION;
	const GREET_OPTION   = Firsencode_Vocative_Settings::GREET_OPTION;
	const POLISH_OPTION  = Firsencode_Vocative_Settings::POLISH_OPTION;
	const POLISH_MODES   = Firsencode_Vocative_Settings::POLISH_MODES;
	const LANGS          = Firsencode_Vocative_Dictionary::LANGS;
	const GENDERS        = Firsencode_Vocative_Dictionary::GENDERS;

	/**
	 * Singleton.
	 *
	 * @var Firsencode_Vocative|null
	 */
	private static $instance = null;

	/**
	 * Dictionary repository.
	 *
	 * @var Firsencode_Vocative_Dictionary
	 */
	private $dictionary;

	/**
	 * Per-request lookup cache.
	 *
	 * @var array<string, string>
	 */
	private $cache = array();

	/**
	 * Get the instance.
	 *
	 * @return Firsencode_Vocative
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self( new Firsencode_Vocative_Dictionary() );
			self::$instance->register();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param Firsencode_Vocative_Dictionary $dictionary Dictionary repository.
	 */
	private function __construct( Firsencode_Vocative_Dictionary $dictionary ) {
		$this->dictionary = $dictionary;
	}

	/**
	 * Register hooks of the plugin and its components.
	 *
	 * @return void
	 */
	private function register() {
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ) );

		( new Firsencode_Vocative_Shortcode( $this ) )->register();
		( new Firsencode_Vocative_WooCommerce( $this ) )->register();

		if ( is_admin() ) {
			( new Firsencode_Vocative_Admin( $this ) )->register();
			( new Firsencode_Vocative_Ajax( $this ) )->register();
		}
	}

	/**
	 * Dictionary repository.
	 *
	 * @return Firsencode_Vocative_Dictionary
	 */
	public function dictionary() {
		return $this->dictionary;
	}

	/**
	 * Create/upgrade the table, load the bundled dictionary and move old settings.
	 *
	 * Runs on activation and after an update (activation hooks do not run
	 * when a plugin is updated from a ZIP).
	 *
	 * @return void
	 */
	public static function install() {
		$dictionary = new Firsencode_Vocative_Dictionary();
		$dictionary->create_table();
		$dictionary->seed();

		Firsencode_Vocative_Settings::migrate_legacy();
		update_option( self::DB_OPTION, self::DB_VERSION, false );
	}

	/**
	 * Run install() after an update.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( self::DB_OPTION ) ) {
			self::install();
		}
	}

	/**
	 * Vocative of a first name: dictionary first, then rules.
	 *
	 * @param string $name Name in nominative.
	 * @return string
	 */
	public function get_vocative( $name ) {
		$name = trim( wp_strip_all_tags( (string) $name ) );

		// "Іван Петренко" (e.g. a display name): only the first word is a first name.
		if ( preg_match( '/^(\S+)(\s+.+)$/u', $name, $m ) ) {
			return $this->get_vocative( $m[1] ) . $m[2];
		}

		$norm = Firsencode_Vocative_Converter::normalize( $name );

		if ( '' === $norm ) {
			return '';
		}

		$polish = Firsencode_Vocative_Settings::polish_enabled();
		$key    = ( $polish ? 'pl:' : 'uk:' ) . $norm;

		if ( ! isset( $this->cache[ $key ] ) ) {
			$parts  = explode( '-', $norm );
			$result = array();

			foreach ( $parts as $part ) {
				$found    = $this->dictionary->find( $part, $polish );
				$result[] = false !== $found ? $found : self::convert( $part, $polish );
			}

			$whole               = count( $parts ) > 1 ? $this->dictionary->find( $norm, $polish ) : false;
			$this->cache[ $key ] = false !== $whole ? $whole : implode( '-', $result );
		}

		/**
		 * Filters the vocative form of a first name.
		 *
		 * @param string $vocative Vocative.
		 * @param string $name     Name as passed in.
		 */
		return (string) apply_filters( 'firsencode_vocative', $this->cache[ $key ], $name );
	}

	/**
	 * Forget cached lookups after the dictionary changed.
	 *
	 * @return void
	 */
	public function flush_cache() {
		$this->cache = array();
	}

	/**
	 * Rules: Cyrillic names as Ukrainian, Latin names as Polish when Polish is on.
	 *
	 * @param string $name   Single name (no hyphen handling needed here).
	 * @param bool   $polish Whether Polish rules apply to Latin names.
	 * @return string
	 */
	public static function convert( $name, $polish ) {
		$name = Firsencode_Vocative_Converter::normalize( $name );

		if ( $polish && preg_match( '/^[\p{Latin}-]+$/u', $name ) ) {
			return ( new Firsencode_Vocative_Converter_Pl() )->to_vocative( $name );
		}

		return ( new Firsencode_Vocative_Converter() )->to_vocative( $name );
	}

	/**
	 * First name of a user: the profile first name, else the WooCommerce billing first name.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function user_first_name( $user ) {
		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return '';
		}

		$name = trim( (string) $user->first_name );

		if ( '' === $name ) {
			$name = trim( (string) get_user_meta( $user->ID, 'billing_first_name', true ) );
		}

		return $name;
	}

	/**
	 * Admin screen URL.
	 *
	 * @param array $args Extra query arguments.
	 * @return string
	 */
	public static function admin_url( array $args = array() ) {
		return add_query_arg( $args, admin_url( 'users.php?page=' . self::PAGE_SLUG ) );
	}

	/*
	 * Aliases kept for code written against 1.3.x.
	 */

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		return Firsencode_Vocative_Dictionary::table();
	}

	/**
	 * Parse a dictionary CSV.
	 *
	 * @param string $path File path.
	 * @param string $lang Default language.
	 * @return array
	 */
	public static function read_csv( $path, $lang = '' ) {
		return Firsencode_Vocative_Dictionary::read_csv( $path, $lang );
	}

	/**
	 * Validate and normalize a dictionary row.
	 *
	 * @param string $nom    Nominative.
	 * @param string $voc    Vocative.
	 * @param string $gender Gender.
	 * @param string $lang   Language.
	 * @return array|null
	 */
	public static function clean_row( $nom, $voc, $gender, $lang = '' ) {
		return Firsencode_Vocative_Dictionary::clean_row( $nom, $voc, $gender, $lang );
	}

	/**
	 * Whether a string is a plausible first name.
	 *
	 * @param string $name Name.
	 * @return bool
	 */
	public static function is_name( $name ) {
		return Firsencode_Vocative_Dictionary::is_name( $name );
	}

	/**
	 * Whether Latin-script names are declined as Polish.
	 *
	 * @return bool
	 */
	public static function polish_enabled() {
		return Firsencode_Vocative_Settings::polish_enabled();
	}

	/**
	 * Move settings saved by 1.2.x and older.
	 *
	 * @return void
	 */
	public static function migrate_legacy_options() {
		Firsencode_Vocative_Settings::migrate_legacy();
	}
}
