<?php
/**
 * Names dictionary: the custom table, CSV parsing and row validation.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table; lookups are cached per request by Firsencode_Vocative.

/**
 * All access to the {prefix}firsencode_vocative_names table.
 */
final class Firsencode_Vocative_Dictionary {

	const LANGS   = array( '', 'uk', 'pl' );
	const GENDERS = array( 'female', 'male', 'unknown' );

	/**
	 * Bundled dictionaries by language.
	 *
	 * @return array<string, string>
	 */
	public static function bundled_files() {
		return array(
			'uk' => FIRSENCODE_VOCATIVE_PATH . 'data/names.csv',
			'pl' => FIRSENCODE_VOCATIVE_PATH . 'data/names-pl.csv',
		);
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'firsencode_vocative_names';
	}

	/**
	 * Create or upgrade the table.
	 *
	 * @return void
	 */
	public function create_table() {
		global $wpdb;

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta(
			"CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name_nom VARCHAR(191) NOT NULL,
			name_voc VARCHAR(191) NOT NULL DEFAULT '',
			gender ENUM('male','female','unknown') NOT NULL DEFAULT 'unknown',
			lang VARCHAR(5) NOT NULL DEFAULT '',
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY name_nom_unique (name_nom)
			) {$charset};"
		);
	}

	/**
	 * Load the bundled dictionaries.
	 *
	 * Existing entries are never overwritten, except entries whose vocative equals
	 * the nominative and the bundled dictionary knows better (e.g. 1.0.0 shipped
	 * "Станіслав"). Entries without a language get the bundled one.
	 *
	 * @return void
	 */
	public function seed() {
		global $wpdb;

		$table = self::table();

		foreach ( self::bundled_files() as $lang => $path ) {
			foreach ( self::read_csv( $path, $lang ) as $row ) {
				$this->insert_if_missing( $row );
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE %i SET name_voc = IF(name_voc = '' OR name_voc = name_nom, %s, name_voc),
						lang = IF(lang = '', %s, lang) WHERE name_nom = %s",
						$table,
						$row['name_voc'],
						$lang,
						$row['name_nom']
					)
				);
			}
		}
	}

	/**
	 * Vocative from the dictionary. Polish entries are used only while Polish is on.
	 *
	 * @param string $name_nom Normalized nominative.
	 * @param bool   $polish   Whether Polish entries apply.
	 * @return string|false
	 */
	public function find( $name_nom, $polish ) {
		global $wpdb;

		$voc = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT name_voc FROM %i WHERE name_nom = %s AND ( lang <> 'pl' OR %d = 1 ) LIMIT 1",
				self::table(),
				$name_nom,
				$polish ? 1 : 0
			)
		);

		return is_string( $voc ) && '' !== $voc ? $voc : false;
	}

	/**
	 * Add a row unless the name is already there.
	 *
	 * @param array $row Row from clean_row().
	 * @return void
	 */
	public function insert_if_missing( array $row ) {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (name_nom, name_voc, gender, lang) VALUES (%s, %s, %s, %s)',
				self::table(),
				$row['name_nom'],
				$row['name_voc'],
				$row['gender'],
				$row['lang']
			)
		);
	}

	/**
	 * Add a row or replace the vocative and gender of an existing name (CSV import).
	 *
	 * The language is replaced only when the row has one.
	 *
	 * @param array $row Row from clean_row().
	 * @return void
	 */
	public function upsert( array $row ) {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (name_nom, name_voc, gender, lang) VALUES (%s, %s, %s, %s) '
				. 'ON DUPLICATE KEY UPDATE name_voc = VALUES(name_voc), gender = VALUES(gender), '
				. "lang = IF(VALUES(lang) = '', lang, VALUES(lang))",
				self::table(),
				$row['name_nom'],
				$row['name_voc'],
				$row['gender'],
				$row['lang']
			)
		);
	}

	/**
	 * Add a name (id 0) or update one. An update keeps the entry's language.
	 *
	 * @param int   $id  Entry ID, 0 for a new entry.
	 * @param array $row Row from clean_row().
	 * @return int|false Entry ID, or false on a database error.
	 */
	public function save( $id, array $row ) {
		global $wpdb;

		if ( $id ) {
			$data   = array_diff_key( $row, array( 'lang' => true ) );
			$result = $wpdb->update(
				self::table(),
				$data,
				array( 'id' => $id ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);

			return false === $result ? false : (int) $id;
		}

		$result = $wpdb->insert( self::table(), $row, array( '%s', '%s', '%s', '%s' ) );

		return false === $result ? false : (int) $wpdb->insert_id;
	}

	/**
	 * Whether another entry already has this nominative.
	 *
	 * @param string $name_nom Normalized nominative.
	 * @param int    $id       Entry being edited (0 for a new one).
	 * @return bool
	 */
	public function name_taken( $name_nom, $id ) {
		global $wpdb;

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE name_nom = %s AND id <> %d LIMIT 1',
				self::table(),
				$name_nom,
				$id
			)
		);
	}

	/**
	 * Delete an entry.
	 *
	 * @param int $id Entry ID.
	 * @return bool Whether a row was deleted.
	 */
	public function delete( $id ) {
		global $wpdb;

		return $id > 0 && (bool) $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Number of entries matching a search.
	 *
	 * @param string $search Search text ('' for all).
	 * @return int
	 */
	public function count( $search = '' ) {
		global $wpdb;

		$like = '%' . $wpdb->esc_like( $search ) . '%';

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE ( %s = '' OR name_nom LIKE %s OR name_voc LIKE %s )",
				self::table(),
				$search,
				$like,
				$like
			)
		);
	}

	/**
	 * One page of entries matching a search, by name.
	 *
	 * @param string $search Search text ('' for all).
	 * @param int    $limit  Page size.
	 * @param int    $offset Offset.
	 * @return array<int, array<string, string>>
	 */
	public function search( $search, $limit, $offset ) {
		global $wpdb;

		$like = '%' . $wpdb->esc_like( $search ) . '%';

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, name_nom, name_voc, gender, lang FROM %i
				WHERE ( %s = '' OR name_nom LIKE %s OR name_voc LIKE %s ) ORDER BY name_nom ASC LIMIT %d OFFSET %d",
				self::table(),
				$search,
				$like,
				$like,
				$limit,
				$offset
			),
			ARRAY_A
		);
	}

	/**
	 * All entries for the CSV export.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function all() {
		global $wpdb;

		return (array) $wpdb->get_results(
			$wpdb->prepare( 'SELECT name_nom, name_voc, gender, lang FROM %i ORDER BY name_nom ASC', self::table() ),
			ARRAY_A
		);
	}

	/**
	 * Parse a dictionary CSV (name_nom,name_voc,gender[,lang]). Invalid rows are skipped.
	 *
	 * @param string $path File path.
	 * @param string $lang Language for rows without a lang column ('', 'uk' or 'pl').
	 * @return array<int, array{name_nom: string, name_voc: string, gender: string, lang: string}>
	 */
	public static function read_csv( $path, $lang = '' ) {
		$rows = array();

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reading a local CSV.
		$handle = is_readable( $path ) ? fopen( $path, 'r' ) : false;

		if ( false === $handle ) {
			return $rows;
		}

		$header = fgetcsv( $handle );
		$header = is_array( $header ) ? array_map( 'trim', $header ) : array();

		if ( isset( $header[0] ) ) {
			$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $header[0] ); // UTF-8 BOM.
		}

		if ( in_array( 'name_nom', $header, true ) ) {
			$line = fgetcsv( $handle );

			while ( false !== $line ) {
				if ( count( $line ) === count( $header ) ) {
					$map = array_combine( $header, $line );
					$row = self::clean_row(
						$map['name_nom'] ?? '',
						$map['name_voc'] ?? '',
						$map['gender'] ?? 'unknown',
						$map['lang'] ?? $lang
					);

					if ( null !== $row ) {
						$rows[] = $row;
					}
				}

				$line = fgetcsv( $handle );
			}
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		return $rows;
	}

	/**
	 * Validate and normalize a dictionary row.
	 *
	 * @param string $nom    Nominative.
	 * @param string $voc    Vocative (empty = generate).
	 * @param string $gender Gender.
	 * @param string $lang   Language: '' (any), 'uk' or 'pl'.
	 * @return array|null Null when the name is not a plausible first name.
	 */
	public static function clean_row( $nom, $voc, $gender, $lang = '' ) {
		$nom = Firsencode_Vocative_Converter::normalize( sanitize_text_field( (string) $nom ) );
		$voc = '' === trim( (string) $voc )
			? ''
			: Firsencode_Vocative_Converter::normalize( sanitize_text_field( (string) $voc ) );

		if ( ! self::is_name( $nom ) || ( '' !== $voc && ! self::is_name( $voc ) ) ) {
			return null;
		}

		$lang   = sanitize_key( (string) $lang );
		$lang   = in_array( $lang, self::LANGS, true ) ? $lang : '';
		$polish = 'pl' === $lang || ( '' === $lang && Firsencode_Vocative_Settings::polish_enabled() );

		return array(
			'name_nom' => $nom,
			'name_voc' => '' !== $voc ? $voc : Firsencode_Vocative::convert( $nom, $polish ),
			'gender'   => in_array( $gender, self::GENDERS, true ) ? $gender : 'unknown',
			'lang'     => $lang,
		);
	}

	/**
	 * Letters, apostrophe, hyphen and spaces only; 2–60 characters.
	 *
	 * @param string $name Name.
	 * @return bool
	 */
	public static function is_name( $name ) {
		$length = mb_strlen( (string) $name, 'UTF-8' );

		return $length >= 2 && $length <= 60 && (bool) preg_match( "/^[\\p{L}][\\p{L}' -]*$/u", (string) $name );
	}
}
