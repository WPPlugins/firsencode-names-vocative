<?php
/**
 * Admin screen template. Rendered by Firsencode_Vocative_Admin::render_page().
 *
 * @package FirsencodeNamesVocative
 *
 * @var Firsencode_Vocative_Admin $this    Admin controller.
 * @var string                    $search  Search text.
 * @var int                       $paged   Current page.
 * @var int                       $pages   Number of pages.
 * @var int                       $total   Matching names.
 * @var array                     $names   Rows of the current page.
 * @var string                    $notice  Notice key.
 * @var int                       $count   Number of imported names.
 * @var string                    $polish  Polish mode.
 * @var array                     $genders Gender labels.
 * @var array                     $langs   Language labels.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable Generic.Files.LineLength -- Template with translatable sentences.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside a method, not in the global scope.
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Name vocatives', 'firsencode-names-vocative' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=firsencode_vocative_export' ), 'firsencode_vocative_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'firsencode-names-vocative' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( 'imported' === $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p>
			<?php
			/* translators: %d: number of names. */
			echo esc_html( sprintf( _n( '%d name imported or updated.', '%d names imported or updated.', $count, 'firsencode-names-vocative' ), $count ) );
			?>
		</p></div>
	<?php elseif ( 'import_error' === $notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The file is not a valid CSV with the columns name_nom,name_voc,gender.', 'firsencode-names-vocative' ); ?></p></div>
	<?php elseif ( 'settings' === $notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'firsencode-names-vocative' ); ?></p></div>
	<?php endif; ?>

	<p>
		<?php esc_html_e( 'The vocative case is used to address customers by name: “Анно!”, “Андрію!”, “Piotrze!”. Names that are not in this dictionary are converted by rules.', 'firsencode-names-vocative' ); ?>
		<?php esc_html_e( 'Use it in WooCommerce emails with the {customer_vocative} placeholder, on pages with [firsencode_vocative name="Анна"], or in code with firsencode_get_vocative( $name ).', 'firsencode-names-vocative' ); ?>
	</p>

	<form method="get" class="search-form" style="margin:1em 0">
		<input type="hidden" name="page" value="<?php echo esc_attr( Firsencode_Vocative::PAGE_SLUG ); ?>" />
		<label class="screen-reader-text" for="fc-vocative-search"><?php esc_html_e( 'Search names', 'firsencode-names-vocative' ); ?></label>
		<input type="search" id="fc-vocative-search" name="s" value="<?php echo esc_attr( $search ); ?>" />
		<?php submit_button( __( 'Search names', 'firsencode-names-vocative' ), '', '', false ); ?>
	</form>

	<table class="widefat striped" id="fc-vocative-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name (nominative)', 'firsencode-names-vocative' ); ?></th>
				<th><?php esc_html_e( 'Vocative', 'firsencode-names-vocative' ); ?></th>
				<th><?php esc_html_e( 'Gender', 'firsencode-names-vocative' ); ?></th>
				<th><?php esc_html_e( 'Language', 'firsencode-names-vocative' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'firsencode-names-vocative' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<tr class="fc-vocative-new" data-id="0">
				<td><input type="text" class="fc-nom" placeholder="<?php esc_attr_e( 'New name', 'firsencode-names-vocative' ); ?>" aria-label="<?php esc_attr_e( 'New name', 'firsencode-names-vocative' ); ?>" /></td>
				<td><input type="text" class="fc-voc" aria-label="<?php esc_attr_e( 'Vocative', 'firsencode-names-vocative' ); ?>" /></td>
				<td><?php $this->gender_select( 'unknown', $genders ); ?></td>
				<td><?php echo esc_html( $langs[''] ); ?></td>
				<td>
					<button type="button" class="button fc-generate"><?php esc_html_e( 'Suggest', 'firsencode-names-vocative' ); ?></button>
					<button type="button" class="button button-primary fc-save"><?php esc_html_e( 'Add', 'firsencode-names-vocative' ); ?></button>
					<span class="fc-status" aria-live="polite"></span>
				</td>
			</tr>
			<?php foreach ( $names as $row ) : ?>
				<tr data-id="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<td><input type="text" class="fc-nom" value="<?php echo esc_attr( $row['name_nom'] ); ?>" aria-label="<?php esc_attr_e( 'Name (nominative)', 'firsencode-names-vocative' ); ?>" /></td>
					<td><input type="text" class="fc-voc" value="<?php echo esc_attr( $row['name_voc'] ); ?>" aria-label="<?php esc_attr_e( 'Vocative', 'firsencode-names-vocative' ); ?>" /></td>
					<td><?php $this->gender_select( $row['gender'], $genders ); ?></td>
					<td><?php echo esc_html( $langs[ $row['lang'] ] ?? $langs[''] ); ?></td>
					<td>
						<button type="button" class="button button-primary fc-save"><?php esc_html_e( 'Save', 'firsencode-names-vocative' ); ?></button>
						<button type="button" class="button fc-delete"><?php esc_html_e( 'Delete', 'firsencode-names-vocative' ); ?></button>
						<span class="fc-status" aria-live="polite"></span>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php
	if ( $pages > 1 ) {
		echo '<div class="tablenav"><div class="tablenav-pages">';
		echo wp_kses_post(
			paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
				)
			)
		);
		echo '</div></div>';
	}
	?>
	<p class="description">
		<?php
		/* translators: %d: number of names. */
		echo esc_html( sprintf( _n( '%d name in the dictionary.', '%d names in the dictionary.', $total, 'firsencode-names-vocative' ), $total ) );
		?>
	</p>

	<h2><?php esc_html_e( 'Import CSV', 'firsencode-names-vocative' ); ?></h2>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="firsencode_vocative_import" />
		<?php wp_nonce_field( 'firsencode_vocative_import' ); ?>
		<p>
			<label for="fc-vocative-csv"><?php esc_html_e( 'CSV with the columns name_nom,name_voc,gender and an optional lang column (uk or pl), UTF-8, up to 1 MB. Existing names are updated.', 'firsencode-names-vocative' ); ?></label><br />
			<input type="file" name="fc_csv" id="fc-vocative-csv" accept=".csv,text/csv" />
		</p>
		<?php submit_button( __( 'Import', 'firsencode-names-vocative' ), 'secondary' ); ?>
	</form>

	<h2><?php esc_html_e( 'Settings', 'firsencode-names-vocative' ); ?></h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="firsencode_vocative_settings" />
		<?php wp_nonce_field( 'firsencode_vocative_settings' ); ?>
		<label>
			<input type="checkbox" name="collect" value="1" <?php checked( Firsencode_Vocative_Settings::collect_enabled() ); ?> />
			<?php esc_html_e( 'Add first names from new WooCommerce orders to this dictionary so you can review their vocative (only the first name is stored).', 'firsencode-names-vocative' ); ?>
		</label>
		<br />
		<label>
			<input type="checkbox" name="greeting" value="1" <?php checked( Firsencode_Vocative_Settings::greeting_enabled() ); ?> />
			<?php esc_html_e( 'Greet customers in the vocative in WooCommerce customer emails ("Hi Миколо,"). Addresses and admin emails are not changed.', 'firsencode-names-vocative' ); ?>
		</label>
		<fieldset style="margin-top:1em">
			<legend><strong><?php esc_html_e( 'Polish names (Latin script)', 'firsencode-names-vocative' ); ?></strong></legend>
			<label><input type="radio" name="polish" value="auto" <?php checked( ! in_array( $polish, array( 'yes', 'no' ), true ) ); ?> /> <?php esc_html_e( 'Automatic: on when the site language is Polish', 'firsencode-names-vocative' ); ?></label><br />
			<label><input type="radio" name="polish" value="yes" <?php checked( 'yes', $polish ); ?> /> <?php esc_html_e( 'Always decline Latin-script names as Polish (Anna → Anno, Piotr → Piotrze)', 'firsencode-names-vocative' ); ?></label><br />
			<label><input type="radio" name="polish" value="no" <?php checked( 'no', $polish ); ?> /> <?php esc_html_e( 'Off: Latin-script names stay unchanged', 'firsencode-names-vocative' ); ?></label>
			<p class="description">
				<?php
				echo esc_html(
					Firsencode_Vocative_Settings::polish_enabled()
						? __( 'Polish is on now.', 'firsencode-names-vocative' )
						: __( 'Polish is off now.', 'firsencode-names-vocative' )
				);
				?>
			</p>
		</fieldset>
		<?php submit_button( __( 'Save settings', 'firsencode-names-vocative' ), 'secondary' ); ?>
	</form>
</div>
