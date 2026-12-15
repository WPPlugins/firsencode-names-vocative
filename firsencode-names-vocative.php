<?php
/**
 * Plugin Name: Firsencode Names Vocative – Кличний відмінок
 * Description: Ukrainian and Polish first names in the vocative case (кличний відмінок, wołacz) for emails and pages.
 * Version: 1.4.0
 * Author: Firsencode
 * Text Domain: firsencode-names-vocative
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

define( 'FIRSENCODE_VOCATIVE_FILE', __FILE__ );
define( 'FIRSENCODE_VOCATIVE_PATH', plugin_dir_path( __FILE__ ) );
define( 'FIRSENCODE_VOCATIVE_URL', plugin_dir_url( __FILE__ ) );

require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative-converter.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative-converter-pl.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative-settings.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative-dictionary.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative-shortcode.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative-woocommerce.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/admin/class-firsencode-vocative-admin.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/admin/class-firsencode-vocative-ajax.php';
require_once FIRSENCODE_VOCATIVE_PATH . 'includes/class-firsencode-vocative.php';

register_activation_hook( __FILE__, array( 'Firsencode_Vocative', 'install' ) );

/**
 * Vocative of a first name: "Анна" → "Анно", and "Piotr" → "Piotrze" when Polish is on.
 *
 * Public API used by other Firsencode plugins.
 *
 * @param string $name Name in nominative.
 * @return string
 */
function firsencode_get_vocative( $name ) {
	return Firsencode_Vocative::instance()->get_vocative( $name );
}

Firsencode_Vocative::instance();
