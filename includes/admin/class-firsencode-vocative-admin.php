<?php
/**
 * Admin screen Users → Name vocatives: list, CSV import/export, settings.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu, page and admin-post handlers.
 */
final class Firsencode_Vocative_Admin {

	const PER_PAGE   = 50;
	const CAPABILITY = 'manage_options';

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
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_post_firsencode_vocative_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_firsencode_vocative_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_firsencode_vocative_settings', array( $this, 'handle_settings' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( FIRSENCODE_VOCATIVE_FILE ),
			array( $this, 'action_links' )
		);
	}

	/**
	 * Users → Name vocatives.
	 *
	 * @return void
	 */
	public function admin_menu() {
		$hook = add_users_page(
			esc_html__( 'Name vocatives', 'firsencode-names-vocative' ),
			esc_html__( 'Name vocatives', 'firsencode-names-vocative' ),
			self::CAPABILITY,
			Firsencode_Vocative::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		add_action( 'admin_print_scripts-' . $hook, array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Plugin row link to the dictionary.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( Firsencode_Vocative::admin_url() ),
				esc_html__( 'Dictionary', 'firsencode-names-vocative' )
			)
		);

		return $links;
	}

	/**
	 * Admin assets.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			'firsencode-vocative-admin',
			FIRSENCODE_VOCATIVE_URL . 'assets/admin.js',
			array( 'jquery' ),
			Firsencode_Vocative::VERSION,
			true
		);
		wp_localize_script(
			'firsencode-vocative-admin',
			'firsencodeVocative',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( Firsencode_Vocative_Ajax::NONCE ),
				'saved'         => __( 'Saved', 'firsencode-names-vocative' ),
				'error'         => __( 'Error', 'firsencode-names-vocative' ),
				'confirmDelete' => __( 'Delete this name?', 'firsencode-names-vocative' ),
			)
		);
	}

	/**
	 * Admin screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters and notices.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$notice = isset( $_GET['firsencode_notice'] ) ? sanitize_key( wp_unslash( $_GET['firsencode_notice'] ) ) : '';
		$count  = isset( $_GET['firsencode_count'] ) ? absint( $_GET['firsencode_count'] ) : 0;
		// phpcs:enable

		$dictionary = $this->plugin->dictionary();
		$total      = $dictionary->count( $search );
		$names      = $dictionary->search( $search, self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE );
		$pages      = (int) ceil( $total / self::PER_PAGE );
		$polish     = Firsencode_Vocative_Settings::polish_mode();
		$genders    = array(
			'female'  => __( 'Female', 'firsencode-names-vocative' ),
			'male'    => __( 'Male', 'firsencode-names-vocative' ),
			'unknown' => __( 'Unknown', 'firsencode-names-vocative' ),
		);
		$langs      = array(
			''   => __( 'Any', 'firsencode-names-vocative' ),
			'uk' => __( 'Ukrainian', 'firsencode-names-vocative' ),
			'pl' => __( 'Polish', 'firsencode-names-vocative' ),
		);

		require FIRSENCODE_VOCATIVE_PATH . 'includes/admin/views/admin-page.php';
	}

	/**
	 * Gender select.
	 *
	 * @param string $current Current value.
	 * @param array  $genders Options.
	 * @return void
	 */
	public function gender_select( $current, array $genders ) {
		echo '<select class="fc-gender" aria-label="' . esc_attr__( 'Gender', 'firsencode-names-vocative' ) . '">';
		foreach ( $genders as $value => $label ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $value ),
				selected( $current, $value, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
	}

	/**
	 * Stop unless the current user may manage the dictionary.
	 *
	 * @return void
	 */
	private function require_capability() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Access denied.', 'firsencode-names-vocative' ), 403 );
		}
	}

	/**
	 * Redirect back to the admin screen and stop.
	 *
	 * @param array $args Query arguments.
	 * @return void
	 */
	private function redirect( array $args ) {
		wp_safe_redirect( Firsencode_Vocative::admin_url( $args ) );
		exit;
	}

	/**
	 * CSV import (replaces vocative and gender of existing names).
	 *
	 * @return void
	 */
	public function handle_import() {
		$this->require_capability();
		check_admin_referer( 'firsencode_vocative_import' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only tmp_name/size/error are used.
		$file  = isset( $_FILES['fc_csv'] ) && is_array( $_FILES['fc_csv'] ) ? $_FILES['fc_csv'] : array();
		$tmp   = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$valid = '' !== $tmp && is_uploaded_file( $tmp )
			&& empty( $file['error'] ) && (int) $file['size'] <= MB_IN_BYTES;
		$rows  = $valid ? Firsencode_Vocative_Dictionary::read_csv( $tmp ) : array();

		if ( empty( $rows ) ) {
			$this->redirect( array( 'firsencode_notice' => 'import_error' ) );
		}

		foreach ( $rows as $row ) {
			$this->plugin->dictionary()->upsert( $row );
		}

		$this->redirect(
			array(
				'firsencode_notice' => 'imported',
				'firsencode_count'  => count( $rows ),
			)
		);
	}

	/**
	 * CSV export.
	 *
	 * @return void
	 */
	public function handle_export() {
		$this->require_capability();
		check_admin_referer( 'firsencode_vocative_export' );

		$rows = $this->plugin->dictionary()->all();

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=name-vocatives.csv' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming the CSV.
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'name_nom', 'name_voc', 'gender', 'lang' ) );
		foreach ( $rows as $row ) {
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Save settings.
	 *
	 * @return void
	 */
	public function handle_settings() {
		$this->require_capability();
		check_admin_referer( 'firsencode_vocative_settings' );

		Firsencode_Vocative_Settings::save(
			! empty( $_POST['collect'] ),
			! empty( $_POST['greeting'] ),
			isset( $_POST['polish'] ) ? sanitize_key( wp_unslash( $_POST['polish'] ) ) : 'auto'
		);

		$this->redirect( array( 'firsencode_notice' => 'settings' ) );
	}
}
