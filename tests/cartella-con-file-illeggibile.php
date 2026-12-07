<?php
/**
 * Una cartella vera vista attraverso un flusso che non apre certi file.
 *
 * Serve a provare un file che c'e' ma non si legge (permessi sbagliati, file
 * rovinato) anche quando la suite gira come amministratore del sistema, che i
 * permessi non li sente: togliere la lettura con `chmod` non basterebbe. Ogni
 * percorso `albofinto://<percorso vero>` porta al file vero; si rifiuta di
 * aprire, in lettura, solo un file il cui percorso sotto `$radice` contiene
 * `illeggibile` (nel nome o in una cartella), finche' `$rifiuta` e' vero. Elenco,
 * dimensioni, date e collegamenti restano quelli veri.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa\Tests;

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid, WordPress.PHP.NoSilencedErrors.Discouraged -- i metodi di un flusso hanno i nomi che PHP impone, e girano su file locali veri.

/**
 * Il flusso `albofinto://`.
 */
class CartellaConFileIlleggibile {

	/**
	 * Il nome del flusso.
	 */
	public const SCHEMA = 'albofinto';

	/**
	 * Falso per lasciare aprire anche i file con `illeggibile` nel nome: i permessi corretti sul server.
	 *
	 * @var bool
	 */
	public static bool $rifiuta = true;

	/**
	 * La parte del percorso vero che non conta per la parola `illeggibile`.
	 *
	 * @var string
	 */
	public static string $radice = '';

	/**
	 * Il contesto che PHP assegna al flusso.
	 *
	 * @var resource|null
	 */
	public $context;

	/**
	 * Il file vero aperto.
	 *
	 * @var resource|null
	 */
	private $flusso = null;

	/**
	 * La cartella vera aperta.
	 *
	 * @var resource|null
	 */
	private $cartella = null;

	/**
	 * Registra il flusso, se non c'e' gia'.
	 *
	 * @param string $radice Parte del percorso vero che non conta per la parola `illeggibile`.
	 */
	public static function registra( string $radice = '' ): void {
		self::$rifiuta = true;
		self::$radice  = $radice;

		if ( ! in_array( self::SCHEMA, stream_get_wrappers(), true ) ) {
			stream_wrapper_register( self::SCHEMA, self::class );
		}
	}

	/**
	 * Toglie il flusso.
	 */
	public static function togli(): void {
		if ( in_array( self::SCHEMA, stream_get_wrappers(), true ) ) {
			stream_wrapper_unregister( self::SCHEMA );
		}
	}

	/**
	 * Il percorso vero dietro un indirizzo del flusso.
	 *
	 * @param string $indirizzo Indirizzo `albofinto://...`.
	 * @return string
	 */
	private static function vero( string $indirizzo ): string {
		return substr( $indirizzo, strlen( self::SCHEMA . '://' ) );
	}

	/**
	 * Apre un file; quelli con `illeggibile` nel nome no.
	 *
	 * @param string $indirizzo Indirizzo.
	 * @param string $modo      Modo.
	 * @return bool
	 */
	public function stream_open( string $indirizzo, string $modo ): bool {
		if ( self::$rifiuta && str_contains( substr( self::vero( $indirizzo ), strlen( self::$radice ) ), 'illeggibile' ) ) {
			return false;
		}

		$flusso = @fopen( self::vero( $indirizzo ), $modo );

		if ( false === $flusso ) {
			return false;
		}

		$this->flusso = $flusso;

		return true;
	}

	/**
	 * Legge un pezzo.
	 *
	 * @param int $quanti Byte.
	 * @return string|false
	 */
	public function stream_read( int $quanti ) {
		return fread( $this->flusso, $quanti );
	}

	/**
	 * Scrive un pezzo.
	 *
	 * @param string $dati Dati.
	 * @return int|false
	 */
	public function stream_write( string $dati ) {
		return fwrite( $this->flusso, $dati );
	}

	/**
	 * Vero a fine file.
	 *
	 * @return bool
	 */
	public function stream_eof(): bool {
		return feof( $this->flusso );
	}

	/**
	 * Chiude il file.
	 */
	public function stream_close(): void {
		fclose( $this->flusso );
	}

	/**
	 * Le informazioni del file aperto.
	 *
	 * @return array<int|string, int>|false
	 */
	public function stream_stat() {
		return fstat( $this->flusso );
	}

	/**
	 * Le informazioni di un percorso, senza seguire il collegamento se richiesto.
	 *
	 * @param string $indirizzo Indirizzo.
	 * @param int    $modo      Bandierine di PHP.
	 * @return array<int|string, int>|false
	 */
	public function url_stat( string $indirizzo, int $modo ) {
		$vero = self::vero( $indirizzo );

		return ( $modo & STREAM_URL_STAT_LINK ) ? @lstat( $vero ) : @stat( $vero );
	}

	/**
	 * Apre una cartella.
	 *
	 * @param string $indirizzo Indirizzo.
	 * @return bool
	 */
	public function dir_opendir( string $indirizzo ): bool {
		$cartella = @opendir( self::vero( $indirizzo ) );

		if ( false === $cartella ) {
			return false;
		}

		$this->cartella = $cartella;

		return true;
	}

	/**
	 * La voce dopo.
	 *
	 * @return string|false
	 */
	public function dir_readdir() {
		return readdir( $this->cartella );
	}

	/**
	 * Torna alla prima voce.
	 *
	 * @return bool
	 */
	public function dir_rewinddir(): bool {
		rewinddir( $this->cartella );

		return true;
	}

	/**
	 * Chiude la cartella.
	 *
	 * @return bool
	 */
	public function dir_closedir(): bool {
		closedir( $this->cartella );

		return true;
	}
}
