<?php
/**
 * WooCommerce integration: email placeholder, email greeting, name collection.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Uses the vocative in WooCommerce emails. The hooks do nothing without WooCommerce.
 */
final class Firsencode_Vocative_WooCommerce {

	/**
	 * Plugin.
	 *
	 * @var Firsencode_Vocative
	 */
	private $plugin;

	/**
	 * Whether the customer email being rendered right now greets in the vocative.
	 *
	 * @var bool
	 */
	private $greeting = false;

	/**
	 * Constructor.
	 *
	 * @param Firsencode_Vocative $plugin Plugin.
	 */
	public function __construct( Firsencode_Vocative $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_email_format_string', array( $this, 'email_placeholder' ), 10, 2 );
		add_action( 'woocommerce_email_header', array( $this, 'greeting_start' ), 1, 2 );
		add_action( 'woocommerce_email_footer', array( $this, 'greeting_stop' ), 99 );
		add_filter( 'woocommerce_order_get_billing_first_name', array( $this, 'greeting_name' ), 10, 2 );

		if ( Firsencode_Vocative_Settings::collect_enabled() ) {
			add_action( 'woocommerce_checkout_order_created', array( $this, 'collect_from_order' ) );
			add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'collect_from_order' ) );
		}
	}

	/**
	 * {customer_vocative} placeholder in WooCommerce email subjects, headings and texts.
	 *
	 * @param string $text  Text.
	 * @param mixed  $email WC_Email instance.
	 * @return string
	 */
	public function email_placeholder( $text, $email ) {
		if ( ! is_string( $text ) || false === strpos( $text, '{customer_vocative}' ) ) {
			return $text;
		}

		$name   = '';
		$object = is_object( $email ) && isset( $email->object ) ? $email->object : null;

		if ( $object instanceof WC_Order ) {
			$name = $object->get_billing_first_name();
		} elseif ( $object instanceof WP_User ) {
			$name = Firsencode_Vocative::user_first_name( $object );
		}

		return str_replace( '{customer_vocative}', $this->plugin->get_vocative( $name ), $text );
	}

	/**
	 * Start of a WooCommerce email body: switch the greeting on for customer emails.
	 *
	 * @param string $heading Heading.
	 * @param mixed  $email   WC_Email instance.
	 * @return void
	 */
	public function greeting_start( $heading = '', $email = null ) {
		$this->greeting = Firsencode_Vocative_Settings::greeting_enabled()
			&& is_object( $email )
			&& method_exists( $email, 'is_customer_email' )
			&& $email->is_customer_email();
	}

	/**
	 * End of a WooCommerce email body.
	 *
	 * @return void
	 */
	public function greeting_stop() {
		$this->greeting = false;
	}

	/**
	 * Inside a customer email body, the order's first name ("Hi %s,") is shown in the vocative.
	 * Addresses use their own data and stay in the nominative; saving is not affected (edit context).
	 *
	 * @param string $value First name.
	 * @param mixed  $order Order.
	 * @return string
	 *
	 * phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Hook signature.
	 */
	public function greeting_name( $value, $order = null ) {
		if ( ! $this->greeting || ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}

		return $this->plugin->get_vocative( $value );
	}
	// phpcs:enable

	/**
	 * Optionally add first names from new orders to the dictionary for review.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function collect_from_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$row = Firsencode_Vocative_Dictionary::clean_row( $order->get_billing_first_name(), '', 'unknown' );

		if ( null === $row ) {
			return;
		}

		$row['name_voc'] = $this->plugin->get_vocative( $row['name_nom'] );
		$this->plugin->dictionary()->insert_if_missing( $row );
	}
}
