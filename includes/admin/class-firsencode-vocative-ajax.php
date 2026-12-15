<?php
/**
 * AJAX handlers of the dictionary table.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Save, delete and suggest from the admin table.
 */
final class Firsencode_Vocative_Ajax {

	const NONCE = 'firsencode_vocative_ajax';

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
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_firsencode_vocative_save', array( $this, 'save' ) );
		add_action( 'wp_ajax_firsencode_vocative_delete', array( $this, 'delete' ) );
		add_action( 'wp_ajax_firsencode_vocative_generate', array( $this, 'generate' ) );
	}

	/**
	 * Nonce and capability check.
	 *
	 * @return void
	 */
	private function guard() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( Firsencode_Vocative_Admin::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Access denied.', 'firsencode-names-vocative' ) ), 403 );
		}
	}

	/**
	 * Add or update a name.
	 *
	 * @return void
	 */
	public function save() {
		$this->guard();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard().
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$row = Firsencode_Vocative_Dictionary::clean_row(
			isset( $_POST['name_nom'] ) ? sanitize_text_field( wp_unslash( $_POST['name_nom'] ) ) : '',
			isset( $_POST['name_voc'] ) ? sanitize_text_field( wp_unslash( $_POST['name_voc'] ) ) : '',
			isset( $_POST['gender'] ) ? sanitize_key( wp_unslash( $_POST['gender'] ) ) : 'unknown'
		);
		// phpcs:enable

		if ( null === $row ) {
			$message = __(
				'Enter a name using letters, apostrophe or hyphen (2–60 characters).',
				'firsencode-names-vocative'
			);
			wp_send_json_error(
				array( 'message' => $message ),
				400
			);
		}

		$dictionary = $this->plugin->dictionary();

		if ( $dictionary->name_taken( $row['name_nom'], $id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'This name is already in the dictionary.', 'firsencode-names-vocative' ) ),
				409
			);
		}

		$saved = $dictionary->save( $id, $row );

		if ( false === $saved ) {
			wp_send_json_error(
				array( 'message' => __( 'Database error.', 'firsencode-names-vocative' ) ),
				500
			);
		}

		$this->plugin->flush_cache();
		wp_send_json_success( array_merge( array( 'id' => $saved ), $row ) );
	}

	/**
	 * Delete a name.
	 *
	 * @return void
	 */
	public function delete() {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard().
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

		if ( ! $this->plugin->dictionary()->delete( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Name not found.', 'firsencode-names-vocative' ) ), 404 );
		}

		$this->plugin->flush_cache();
		wp_send_json_success();
	}

	/**
	 * Suggest a vocative.
	 *
	 * @return void
	 */
	public function generate() {
		$this->guard();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard().
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

		if ( ! Firsencode_Vocative_Dictionary::is_name( Firsencode_Vocative_Converter::normalize( $name ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a name first.', 'firsencode-names-vocative' ) ), 400 );
		}

		wp_send_json_success( array( 'vocative' => $this->plugin->get_vocative( $name ) ) );
	}
}
