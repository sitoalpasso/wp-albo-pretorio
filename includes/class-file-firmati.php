<?php
/**
 * I documenti firmati digitalmente in busta CAdES, con estensione `.p7m`.
 *
 * Gli atti firmati arrivano spesso cosi': il documento e la firma in un file
 * solo, `atto.pdf.p7m`. WordPress non conosce l'estensione, e il meccanismo
 * comune deposita solo i tipi che l'installazione ammette. Qui la si ammette,
 * ma **solo mentre l'albo deposita un suo documento**: la libreria dei media
 * del sito resta com'e'.
 *
 * Il controllo del contenuto e' quello di WordPress, con una correzione: una
 * busta in formato testo (base64, con o senza l'intestazione PEM) viene letta
 * come testo semplice, e WordPress rifiuta il testo semplice per un tipo che
 * non sia testo. La si ammette solo se il contenuto ha davvero la forma di una
 * busta: in binario comincia con una sequenza ASN.1 (byte 0x30 seguito dalla
 * lunghezza in forma lunga), in testo decodifica a una sequenza ASN.1. Vale
 * per il documento principale e gli allegati ulteriori dell'atto; le copie
 * oscurate restano come sono, perche' una busta firmata non si oscura.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Ammissione dei file `.p7m` durante il deposito dei documenti dell'albo.
 */
final class FileFirmati {

	/**
	 * L'estensione delle buste firmate.
	 */
	const ESTENSIONE = 'p7m';

	/**
	 * Il tipo con cui la busta si registra.
	 */
	const TIPO = 'application/pkcs7-mime';

	/**
	 * Quante volte le ammissioni sono accese, per i depositi annidati.
	 *
	 * @var int
	 */
	private static $accese = 0;

	/**
	 * Esegue un deposito con i file firmati ammessi, e poi li toglie.
	 *
	 * @template T
	 * @param callable(): T $deposito Il deposito.
	 * @return T
	 */
	public static function durante( callable $deposito ) {
		if ( 0 === self::$accese++ ) {
			add_filter( 'upload_mimes', array( self::class, 'tipi' ) );
			add_filter( 'wp_check_filetype_and_ext', array( self::class, 'controllo' ), 10, 3 );
		}

		try {
			return $deposito();
		} finally {
			if ( 0 === --self::$accese ) {
				remove_filter( 'upload_mimes', array( self::class, 'tipi' ) );
				remove_filter( 'wp_check_filetype_and_ext', array( self::class, 'controllo' ), 10 );
			}
		}
	}

	/**
	 * I tipi ammessi, con la busta firmata.
	 *
	 * @param mixed $tipi Tipi ammessi per estensione.
	 * @return array<string, string>
	 */
	public static function tipi( $tipi ): array {
		$tipi = is_array( $tipi ) ? $tipi : array();

		$tipi[ self::ESTENSIONE ] = self::TIPO;

		return $tipi;
	}

	/**
	 * Il controllo di WordPress, corretto per la busta in formato testo.
	 *
	 * @param mixed  $dati Esito di WordPress: estensione, tipo, nome corretto.
	 * @param string $file Percorso del file.
	 * @param string $nome Nome del file.
	 * @return mixed
	 */
	public static function controllo( $dati, $file, $nome ) {
		if ( ! is_array( $dati ) || ! empty( $dati['type'] ) ) {
			return $dati;
		}

		if ( self::ESTENSIONE !== strtolower( (string) pathinfo( (string) $nome, PATHINFO_EXTENSION ) ) || ! self::busta( (string) $file ) ) {
			return $dati;
		}

		return array(
			'ext'             => self::ESTENSIONE,
			'type'            => self::TIPO,
			'proper_filename' => false,
		);
	}

	/**
	 * Vero se il contenuto ha la forma di una busta firmata, binaria o in testo.
	 *
	 * @param string $file Percorso del file.
	 * @return bool
	 */
	public static function busta( string $file ): bool {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- si leggono solo i primi byte di un file locale.
		$inizio = is_readable( $file ) ? file_get_contents( $file, false, null, 0, 4096 ) : false;

		if ( ! is_string( $inizio ) || strlen( $inizio ) < 2 ) {
			return false;
		}

		if ( self::sequenza( $inizio ) ) {
			return true;
		}

		$testo = ltrim( $inizio );

		if ( 1 === preg_match( '/\A-----BEGIN [A-Z0-9 ]+-----\r?\n/', $testo, $intestazione ) ) {
			$testo = substr( $testo, strlen( $intestazione[0] ) );
		}

		// I primi caratteri in base64, a capo compresi: devono decodificare a una sequenza.
		if ( 1 !== preg_match( '/\A([A-Za-z0-9+\/]{4}|\r?\n){8,}/', $testo, $pezzo ) ) {
			return false;
		}

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- lettura del formato della busta, non di codice.
		$decodificato = base64_decode( (string) preg_replace( '/\s+/', '', $pezzo[0] ), true );

		return is_string( $decodificato ) && self::sequenza( $decodificato );
	}

	/**
	 * Vero se i byte cominciano con una sequenza ASN.1 in codifica DER o BER.
	 *
	 * @param string $byte Byte.
	 * @return bool
	 */
	private static function sequenza( string $byte ): bool {
		if ( strlen( $byte ) < 2 || "\x30" !== $byte[0] ) {
			return false;
		}

		$lunghezza = ord( $byte[1] );

		/*
		 * Lunghezza indefinita (0x80) o lunga, con da 1 a 4 byte di lunghezza.
		 * La forma breve vale solo sotto i 128 byte, che nessuna busta firmata
		 * ha: ammetterla farebbe passare un testo che comincia con "0".
		 */
		return $lunghezza >= 0x80 && $lunghezza <= 0x84;
	}
}
