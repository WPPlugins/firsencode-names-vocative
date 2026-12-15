<?php
/**
 * [firsencode_vocative] shortcode.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prints a first name in the vocative on pages.
 */
final class Firsencode_Vocative_Shortcode {

	/**
	 * Plugin.
	 *
	 * @var Firsencode_Vocative
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Firsencode_Vocative $plugin Plugin.
	 */
	public function __construct( Firsencode_Vocative $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register the shortcode.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'firsencode_vocative', array( $this, 'render' ) );
	}

	/**
	 * [firsencode_vocative name="Анна"] — or the logged-in user's first name.
	 *
	 * Without a name (a guest, or no first name in the profile) it prints the
	 * default attribute as is: [firsencode_vocative default="друже"].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'name'    => '',
				'default' => '',
			),
			$atts,
			'firsencode_vocative'
		);
		$name = trim( (string) $atts['name'] );

		if ( '' === $name ) {
			$name = Firsencode_Vocative::user_first_name( wp_get_current_user() );
		}

		$voc = '' === $name ? '' : $this->plugin->get_vocative( $name );

		return esc_html( '' === $voc ? (string) $atts['default'] : $voc );
	}
}
