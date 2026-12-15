<?php
/**
 * Rule-based Ukrainian vocative (кличний відмінок) for first names.
 *
 * @package FirsencodeNamesVocative
 */

defined( 'ABSPATH' ) || exit;

/**
 * Heuristic converter used when a name is not in the dictionary.
 *
 * It covers the common patterns of Ukrainian first names; rare and foreign
 * names should be added to the dictionary (Users → Name vocatives).
 */
class Firsencode_Vocative_Converter {

	/**
	 * Normalize a name: trim, unify apostrophes, capitalize each part of a hyphenated name.
	 *
	 * @param string $name Raw name.
	 * @return string
	 */
	public static function normalize( $name ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pure helper, also used without WordPress.
		$name = trim( preg_replace( '/\s+/u', ' ', strip_tags( (string) $name ) ) );
		$name = str_replace( array( '’', 'ʼ', '`', '‘' ), "'", $name );
		$name = mb_strtolower( $name, 'UTF-8' );

		return implode(
			'-',
			array_map(
				static function ( $part ) {
					return mb_strtoupper( mb_substr( $part, 0, 1, 'UTF-8' ), 'UTF-8' )
						. mb_substr( $part, 1, null, 'UTF-8' );
				},
				explode( '-', $name )
			)
		);
	}

	/**
	 * Convert a nominative first name to the vocative.
	 *
	 * @param string $name Name (any case).
	 * @return string Vocative, or the normalized name if no rule applies (e.g. Latin names).
	 */
	public function to_vocative( $name ) {
		$name = self::normalize( $name );

		if ( '' === $name ) {
			return '';
		}

		if ( false !== strpos( $name, '-' ) ) {
			return implode( '-', array_map( array( $this, 'to_vocative' ), explode( '-', $name ) ) );
		}

		if ( ! preg_match( '/^[\p{Cyrillic}\']+$/u', $name ) || mb_strlen( $name, 'UTF-8' ) < 2 ) {
			return $name;
		}

		$len   = mb_strlen( $name, 'UTF-8' );
		$last  = mb_substr( $name, -1, 1, 'UTF-8' );
		$prev  = mb_substr( $name, -2, 1, 'UTF-8' );
		$stem  = mb_substr( $name, 0, $len - 1, 'UTF-8' );
		$stem2 = mb_substr( $name, 0, $len - 2, 'UTF-8' );

		switch ( $last ) {
			case 'а':
				// Ганна → Ганно, Микола → Миколо, Саша → Сашо.
				return $stem . 'о';

			case 'я':
				// Марія → Маріє (after a vowel); Оля → Олю, Леся → Лесю (after a consonant).
				return $stem . ( self::is_vowel( $prev ) || "'" === $prev ? 'є' : 'ю' );

			case 'о':
				// Марко → Марку, Юрко → Юрку; Петро → Петре, Павло → Павле.
				return $stem . ( in_array( $prev, array( 'к', 'г', 'х' ), true ) ? 'у' : 'е' );

			case 'й':
				// Андрій → Андрію.
				return $stem . 'ю';

			case 'ь':
				// Василь → Василе.
				return $stem . 'е';

			case 'г':
				// Олег → Олеже.
				return $stem . 'же';

			case 'к':
			case 'х':
				// Марк → Марку.
				return $name . 'у';
		}

		if ( self::is_consonant( $last ) ) {
			// Федір → Федоре, Яків → Якове (і → о in the last syllable).
			if ( 'і' === $prev && $len > 3 && in_array( $last, array( 'р', 'в' ), true ) ) {
				return $stem2 . 'о' . $last . 'е';
			}

			// Іван → Іване, Олександр → Олександре.
			return $name . 'е';
		}

		return $name;
	}

	/**
	 * Is a lowercase Cyrillic letter a vowel?
	 *
	 * @param string $char Letter.
	 * @return bool
	 */
	private static function is_vowel( $char ) {
		return in_array( $char, array( 'а', 'е', 'є', 'и', 'і', 'ї', 'о', 'у', 'ю', 'я' ), true );
	}

	/**
	 * Is a lowercase Cyrillic letter a consonant?
	 *
	 * @param string $char Letter.
	 * @return bool
	 */
	private static function is_consonant( $char ) {
		return in_array( $char, preg_split( '//u', 'бвгґджзйклмнпрстфхцчшщ', -1, PREG_SPLIT_NO_EMPTY ), true );
	}
}
