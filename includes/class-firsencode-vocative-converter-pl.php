<?php
/**
 * Rule-based Polish vocative (wołacz) for first names.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Heuristic converter for Polish first names that are not in the dictionary.
 *
 * Irregular names (Paweł → Pawle, Aleksander → Aleksandrze, Kacper → Kacprze)
 * are in the bundled dictionary, which is checked first.
 */
class Firsencode_Vocative_Converter_Pl {

	/**
	 * Hard-consonant endings and their vocative replacements, longest first.
	 *
	 * @var array<string, string>
	 */
	const HARD_ENDINGS = array(
		'st' => 'ście',
		'zd' => 'ździe',
		'sł' => 'śle',
		'ł'  => 'le',
		'r'  => 'rze',
		't'  => 'cie',
		'd'  => 'dzie',
		'n'  => 'nie',
		'm'  => 'mie',
		'w'  => 'wie',
		'b'  => 'bie',
		'p'  => 'pie',
		'f'  => 'fie',
		's'  => 'sie',
		'z'  => 'zie',
	);

	/**
	 * Convert a nominative first name to the vocative.
	 *
	 * @param string $name Name (any case).
	 * @return string Vocative, or the normalized name if it is not a Latin-script name or no rule applies.
	 */
	public function to_vocative( $name ) {
		$name = Firsencode_Vocative_Converter::normalize( $name );

		if ( '' === $name ) {
			return '';
		}

		if ( false !== strpos( $name, '-' ) ) {
			return implode( '-', array_map( array( $this, 'to_vocative' ), explode( '-', $name ) ) );
		}

		if ( ! preg_match( '/^\p{Latin}+$/u', $name ) || mb_strlen( $name, 'UTF-8' ) < 2 ) {
			return $name;
		}

		$lower = mb_strtolower( $name, 'UTF-8' );

		if ( self::ends_with( $lower, 'a' ) ) {
			// Kasia → Kasiu, Marysia → Marysiu, Zuzia → Zuziu (soft diminutives).
			// Short -nia only: Ania → Aniu, but Stefania → Stefanio.
			$soft = preg_match( '/(si|zi|ci|dzi)a$/u', $lower )
				|| ( mb_strlen( $lower, 'UTF-8' ) <= 5 && self::ends_with( $lower, 'nia' ) );

			if ( $soft ) {
				return self::replace_end( $name, 1, 'u' );
			}

			// Ola → Olu, Ela → Elu, Pola → Polu (short diminutives in -la).
			if ( mb_strlen( $lower, 'UTF-8' ) <= 4 && preg_match( '/[aeiouyó]la$/u', $lower ) ) {
				return self::replace_end( $name, 1, 'u' );
			}

			// Anna → Anno, Katarzyna → Katarzyno, Maria → Mario, Kuba → Kubo.
			return self::replace_end( $name, 1, 'o' );
		}

		// Marek → Marku, Jacek → Jacku, Bartek → Bartku.
		if ( self::ends_with( $lower, 'ek' ) && mb_strlen( $lower, 'UTF-8' ) > 3 ) {
			return self::replace_end( $name, 2, 'ku' );
		}

		// Henryk → Henryku, Wojciech → Wojciechu; Tomasz → Tomaszu, Maciej → Macieju, Karol → Karolu.
		if ( preg_match( '/(k|g|ch|sz|cz|rz|ż|dż|j|l|c|ś|ź|ć|ń)$/u', $lower ) ) {
			return $name . 'u';
		}

		foreach ( self::HARD_ENDINGS as $ending => $replacement ) {
			if ( self::ends_with( $lower, $ending ) ) {
				// Piotr → Piotrze, Robert → Robercie, Jan → Janie, Adam → Adamie, Michał → Michale.
				return self::replace_end( $name, mb_strlen( $ending, 'UTF-8' ), $replacement );
			}
		}

		// Names ending in a vowel other than -a (Jerzy, Antoni, Bruno, Noemi) stay unchanged.
		return $name;
	}

	/**
	 * Case-sensitive suffix check for lowercase strings.
	 *
	 * @param string $haystack Lowercase string.
	 * @param string $needle   Lowercase suffix.
	 * @return bool
	 */
	private static function ends_with( $haystack, $needle ) {
		$length = mb_strlen( $needle, 'UTF-8' );

		return mb_substr( $haystack, -$length, null, 'UTF-8' ) === $needle;
	}

	/**
	 * Replace the last $count characters of a name.
	 *
	 * @param string $name        Name.
	 * @param int    $count       Characters to drop.
	 * @param string $replacement New ending.
	 * @return string
	 */
	private static function replace_end( $name, $count, $replacement ) {
		return mb_substr( $name, 0, mb_strlen( $name, 'UTF-8' ) - $count, 'UTF-8' ) . $replacement;
	}
}
