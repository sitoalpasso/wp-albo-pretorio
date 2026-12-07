<?php
/**
 * La preparazione di un backup grande: le impronte calcolate una volta (ALBO-35).
 *
 * Per leggere un backup l'albo calcola l'impronta di ogni file dell'archivio,
 * e quella dell'archivio intero, che lo riconosce da una richiesta all'altra.
 * Con un archivio di qualche gigabyte i conti non stanno nel tempo di una
 * richiesta. La preparazione li fa una volta sola, a blocchi, una richiesta
 * dopo l'altra, e li salva. Il rapporto, l'avvio e i blocchi dell'importazione
 * li riusano finche' il file resta quello: lo dice il legame, cioe'
 * dimensione, data di modifica e indice dell'archivio.
 *
 * La stessa preparazione serve ai documenti di Albo Pretorio On line installato
 * sullo stesso sito (`SorgenteSito`): li' il legame e' l'elenco della cartella,
 * con nome, dimensione e data di ogni file, e non c'e' un file intero di cui
 * calcolare l'impronta.
 *
 * Le impronte dei file si salvano a pezzi, in piu' impostazioni: una sola
 * impostazione con migliaia di file potrebbe superare il limite di una
 * richiesta alla banca dati dei server piu' vecchi.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Le impronte di un backup, calcolate a blocchi e salvate.
 */
final class PreparazioneBackup {

	/**
	 * L'impostazione con lo stato della preparazione.
	 *
	 * @var string
	 */
	const OPZIONE = 'albo_pretorio_preparazione_backup';

	/**
	 * Il prefisso delle impostazioni con le impronte, seguito dal numero del pezzo.
	 *
	 * @var string
	 */
	const PREFISSO_PEZZO = 'albo_pretorio_preparazione_backup_pezzo_';

	/**
	 * Le impronte di file in un pezzo salvato.
	 *
	 * @var int
	 */
	const VOCI_PER_PEZZO = 200;

	/**
	 * Il nome del lucchetto della preparazione.
	 *
	 * @var string
	 */
	const LUCCHETTO = 'albo_preparazione_backup';

	/**
	 * Per le prove: voci e byte al piu' in un blocco; nulli senza limite.
	 *
	 * @var array{voci: int|null, byte: int|null}
	 */
	private static array $limiti_di_prova = array(
		'voci' => null,
		'byte' => null,
	);

	/**
	 * Fissa, per le prove, quante voci e quanti byte legge al piu' un blocco.
	 *
	 * Con un archivio di prova piccolo il tempo non finisce mai: cosi' la
	 * preparazione si ferma a meta' senza aspettare l'orologio.
	 *
	 * @param int|null $voci Voci al piu', nullo senza limite.
	 * @param int|null $byte Byte al piu', nullo senza limite.
	 */
	public static function fissa_limiti( ?int $voci, ?int $byte ): void {
		self::$limiti_di_prova = array(
			'voci' => $voci,
			'byte' => $byte,
		);
	}

	/**
	 * Un blocco della preparazione del backup indicato.
	 *
	 * Riprende da dove era arrivato il blocco prima, se il file e' ancora
	 * quello; altrimenti ricomincia. Un file che non e' un archivio non ha
	 * niente da preparare: la lettura di sempre gli basta.
	 *
	 * @param string     $percorso Backup, gia' scelto fra quelli della cartella.
	 * @param float|null $scadenza Istante oltre il quale il blocco si ferma; nullo senza limite.
	 * @return array{pronta: bool, voci_fatte: int, voci: int, byte_fatti: int, byte: int}|\WP_Error
	 */
	public static function prepara( string $percorso, ?float $scadenza ) {
		$legame = self::legame( $percorso );

		if ( null === $legame && SorgenteSito::e_sito( $percorso ) ) {
			return new \WP_Error( 'albo_importazione_lettura', __( 'Albo Pretorio On line di questo sito non si legge: la cartella dei documenti non si legge.', 'albo-pretorio-pa' ) );
		}

		if ( null === $legame ) {
			return array(
				'pronta'     => true,
				'voci_fatte' => 0,
				'voci'       => 0,
				'byte_fatti' => 0,
				'byte'       => 0,
			);
		}

		$lucchetto = Lucchetti::nome( self::LUCCHETTO );

		if ( ! Lucchetti::prendi( $lucchetto, 0 ) ) {
			return new \WP_Error( 'albo_importazione_preparazione_occupata', __( 'La preparazione di un backup e\' gia\' in corso in un\'altra richiesta. Si aspetta qualche secondo e si riprova.', 'albo-pretorio-pa' ) );
		}

		try {
			return self::prepara_dentro( $percorso, $legame, $scadenza );
		} finally {
			Lucchetti::lascia( $lucchetto );
		}
	}

	/**
	 * Il blocco, con il lucchetto preso.
	 *
	 * @param string     $percorso Backup.
	 * @param string     $legame   Legame attuale del file.
	 * @param float|null $scadenza Istante oltre il quale ci si ferma.
	 * @return array{pronta: bool, voci_fatte: int, voci: int, byte_fatti: int, byte: int}|\WP_Error
	 */
	private static function prepara_dentro( string $percorso, string $legame, ?float $scadenza ) {
		$stato = self::stato();

		// Le impronte salvate devono esserci tutte: un pezzo mancante o rovinato fa ricominciare.
		$salvate = null === $stato ? null : self::impronte( $stato );
		$intera  = null !== $salvate && ( 'pronta' !== $stato['fase'] || count( $salvate ) === $stato['voci'] );

		// Un file della cartella che non si leggeva e ora si apre (permessi corretti sul server) non cambia nome, dimensione
		// ne' data: il legame non lo vede, e senza questo controllo resterebbe escluso a ogni rilettura.
		$riaperti = $intera && 'pronta' === $stato['fase'] && SorgenteSito::e_sito( $percorso ) && SorgenteSito::si_riapre( $salvate );

		if ( ! $intera || $riaperti || $stato['percorso'] !== $percorso || ! hash_equals( $stato['legame'], $legame ) ) {
			$importazione = Importazione::stato();

			// Una sola preparazione alla volta: quella di un backup che si sta importando non si butta.
			if ( null !== $stato && Importazione::in_corso() && is_array( $importazione ) && (string) ( $importazione['percorso'] ?? '' ) === $stato['percorso'] && $stato['percorso'] !== $percorso ) {
				return new \WP_Error( 'albo_importazione_preparazione_in_uso', __( 'Si sta importando un altro backup, e la sua preparazione serve ai blocchi che restano: si finisce o si interrompe quella importazione, poi si legge questo backup.', 'albo-pretorio-pa' ) );
			}

			self::cancella();

			$stato = array(
				'percorso'  => $percorso,
				'legame'    => $legame,
				'fase'      => 'voci',
				'posizione' => 0,
				'voci'      => 0,
				'pezzi'     => 0,
				'sql'       => array(),
				'byte'      => SorgenteSito::e_sito( $percorso ) ? SorgenteSito::byte() : (int) filesize( $percorso ),
				'letti'     => 0,
				'conto'     => null,
				'impronta'  => null,
			);

			if ( ! update_option( self::OPZIONE, $stato, false ) ) {
				return self::errore_non_salvata();
			}
		}

		if ( 'voci' === $stato['fase'] ) {
			$file   = self::impronte( $stato );
			$scorse = null === $file ? null : self::prepara_voci( $percorso, $stato['posizione'], $file, $stato['sql'], $scadenza );

			if ( null === $scorse ) {
				self::cancella();

				return self::errore_non_salvata();
			}

			if ( is_wp_error( $scorse ) ) {
				self::cancella();

				return $scorse;
			}

			// Una voce che da sola non sta nel tempo del blocco: ogni blocco ripartirebbe da lei, senza fine. Si dice che cosa alzare.
			if ( ! $scorse['finito'] && null !== $scorse['a_meta'] && $scorse['posizione'] === $stato['posizione'] ) {
				return new \WP_Error(
					'albo_importazione_tempo',
					sprintf(
						SorgenteSito::e_sito( $percorso )
							/* translators: %s: nome del file nella cartella. */
							? __( 'I documenti non si preparano: il file %s della cartella, da solo, non si legge nel tempo che il server concede a una richiesta. Non si e\' scritto nessun atto, e quanto preparato finora resta. Va alzato il tempo massimo di esecuzione di PHP (max_execution_time) di questo sito; poi si riprova.', 'albo-pretorio-pa' )
							/* translators: %s: nome del file nell'archivio. */
							: __( 'Il backup non si prepara: il file %s dell\'archivio, da solo, non si legge nel tempo che il server concede a una richiesta. Non si e\' scritto nessun atto, e quanto preparato finora resta. Va alzato il tempo massimo di esecuzione di PHP (max_execution_time) di questo sito; poi si riprova.', 'albo-pretorio-pa' ),
						$scorse['a_meta']
					)
				);
			}

			$nuove = array_diff_key( $scorse['file'], $file );

			foreach ( array_chunk( $nuove, self::VOCI_PER_PEZZO, true ) as $pezzo ) {
				// Il pezzo si scrive prima dello stato che lo conta: se la richiesta si ferma in mezzo, il pezzo si riscrive.
				delete_option( self::PREFISSO_PEZZO . $stato['pezzi'] );

				if ( ! add_option( self::PREFISSO_PEZZO . $stato['pezzi'], $pezzo, '', false ) ) {
					return self::errore_non_salvata();
				}

				++$stato['pezzi'];
			}

			$stato['posizione'] = $scorse['posizione'];
			$stato['voci']      = count( $scorse['file'] );
			$stato['sql']       = $scorse['sql'];

			if ( $scorse['finito'] && SorgenteSito::e_sito( $percorso ) ) {
				// Una cartella non ha un file intero da riconoscere: la riconosce il legame, che si ricontrolla qui, a scorsa finita.
				if ( ! hash_equals( $legame, (string) SorgenteSito::legame() ) ) {
					self::cancella();

					return self::avanzamento( null, $percorso );
				}

				$stato['fase']     = 'pronta';
				$stato['impronta'] = $legame;
			} elseif ( $scorse['finito'] ) {
				$stato['fase'] = 'impronta';
			}

			if ( ! self::salva( $stato ) ) {
				return self::errore_non_salvata();
			}
		}

		if ( 'impronta' === $stato['fase'] && ( null === $scadenza || microtime( true ) <= $scadenza ) ) {
			$conto = LettoreBackup::impronta_a_pezzi( $percorso, $stato['letti'], $stato['conto'], $scadenza, self::$limiti_di_prova['byte'] );

			// Il conto a meta' rovinato, o il file che non si rilegge: si ricomincia da capo al blocco dopo.
			if ( null === $conto ) {
				self::cancella();

				return self::avanzamento( null, $percorso );
			}

			$stato['letti'] = $conto['posizione'];
			$stato['conto'] = $conto['conto'];

			if ( $conto['finito'] ) {
				// Il file cambiato durante la preparazione non si riconosce piu': si ricomincia al blocco dopo.
				if ( ! hash_equals( $legame, (string) LettoreBackup::legame( $percorso ) ) ) {
					self::cancella();

					return self::avanzamento( null, $percorso );
				}

				$stato['fase']     = 'pronta';
				$stato['impronta'] = $conto['impronta'];
			}

			if ( ! self::salva( $stato ) ) {
				return self::errore_non_salvata();
			}
		}

		return self::avanzamento( $stato, $percorso );
	}

	/**
	 * Le impronte preparate del backup indicato, se sono pronte e il file e' ancora quello.
	 *
	 * @param string $percorso Backup.
	 * @return array{impronta: string, file: array<string, array{impronta: string, byte: int, indice: int}>, sql: array<int, array{nome: string, byte: int, indice: int}>}|null
	 */
	public static function preparate( string $percorso ): ?array {
		$stato = self::stato();

		if ( null === $stato || 'pronta' !== $stato['fase'] || $stato['percorso'] !== $percorso || ! is_string( $stato['impronta'] ) ) {
			return null;
		}

		$legame = self::legame( $percorso );

		if ( null === $legame || ! hash_equals( $stato['legame'], $legame ) ) {
			return null;
		}

		$file = self::impronte( $stato );

		// Un pezzo mancante o rovinato: le impronte non sono tutte, e non si usano.
		if ( null === $file || count( $file ) !== $stato['voci'] ) {
			return null;
		}

		return array(
			'impronta' => $stato['impronta'],
			'file'     => $file,
			'sql'      => $stato['sql'],
		);
	}

	/**
	 * Toglie la preparazione salvata, se e' quella del backup indicato.
	 *
	 * Si chiama quando un'importazione finisce o si interrompe: le impronte
	 * portano i nomi dei file dell'archivio, che possono dire di persone, e non
	 * si tengono piu' del necessario.
	 *
	 * @param string $percorso Backup.
	 */
	public static function cancella_di( string $percorso ): void {
		$stato = self::stato();

		if ( null !== $stato && $stato['percorso'] === $percorso ) {
			self::cancella();
		}
	}

	/**
	 * Toglie la preparazione salvata, con tutti i suoi pezzi.
	 */
	public static function cancella(): void {
		global $wpdb;

		delete_option( self::OPZIONE );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- i pezzi sono un numero non noto di impostazioni con lo stesso prefisso.
		$nomi = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( self::PREFISSO_PEZZO ) . '%' ) );

		foreach ( (array) $nomi as $nome ) {
			delete_option( (string) $nome );
		}
	}

	/**
	 * Lo stato salvato della preparazione, se ben formato.
	 *
	 * @return array{percorso: string, legame: string, fase: string, posizione: int, voci: int, pezzi: int, sql: array<int, array{nome: string, byte: int, indice: int}>, byte: int, letti: int, conto: string|null, impronta: string|null}|null
	 */
	public static function stato(): ?array {
		$stato = get_option( self::OPZIONE, null );

		if ( ! is_array( $stato ) ) {
			return null;
		}

		foreach ( array( 'percorso', 'legame', 'fase' ) as $chiave ) {
			if ( ! isset( $stato[ $chiave ] ) || ! is_string( $stato[ $chiave ] ) ) {
				return null;
			}
		}

		foreach ( array( 'posizione', 'voci', 'pezzi', 'byte', 'letti' ) as $chiave ) {
			if ( ! isset( $stato[ $chiave ] ) || ! is_int( $stato[ $chiave ] ) || $stato[ $chiave ] < 0 ) {
				return null;
			}
		}

		if ( ! in_array( $stato['fase'], array( 'voci', 'impronta', 'pronta' ), true ) || ! isset( $stato['sql'] ) || ! is_array( $stato['sql'] ) ) {
			return null;
		}

		foreach ( $stato['sql'] as $voce ) {
			if ( ! is_array( $voce ) || ! isset( $voce['nome'], $voce['byte'], $voce['indice'] ) || ! is_string( $voce['nome'] ) || ! is_int( $voce['byte'] ) || ! is_int( $voce['indice'] ) ) {
				return null;
			}
		}

		$conto    = $stato['conto'] ?? null;
		$impronta = $stato['impronta'] ?? null;

		if ( ( null !== $conto && ! is_string( $conto ) ) || ( null !== $impronta && ( ! is_string( $impronta ) || 1 !== preg_match( '/\A[0-9a-f]{64}\z/', $impronta ) ) ) ) {
			return null;
		}

		$stato['conto']    = $conto;
		$stato['impronta'] = $impronta;

		return $stato;
	}

	/**
	 * Le impronte dei file salvate nei pezzi.
	 *
	 * @param array<string, mixed> $stato Stato della preparazione.
	 * @return array<string, array{impronta: string, byte: int, indice: int}>|null Nullo se un pezzo manca o non e' ben formato.
	 */
	private static function impronte( array $stato ): ?array {
		$file = array();

		for ( $numero = 0; $numero < $stato['pezzi']; $numero++ ) {
			$pezzo = get_option( self::PREFISSO_PEZZO . $numero, null );

			if ( ! is_array( $pezzo ) ) {
				return null;
			}

			foreach ( $pezzo as $nome => $voce ) {
				if ( ! is_array( $voce ) || ! isset( $voce['impronta'], $voce['byte'], $voce['indice'] ) || ! is_string( $voce['impronta'] ) || 1 !== preg_match( '/\A(?:[0-9a-f]{64})?\z/', $voce['impronta'] ) || ! is_int( $voce['byte'] ) || ! is_int( $voce['indice'] ) ) {
					return null;
				}

				$file[ (string) $nome ] = array(
					'impronta' => $voce['impronta'],
					'byte'     => $voce['byte'],
					'indice'   => $voce['indice'],
				);
			}
		}

		return $file;
	}

	/**
	 * Salva lo stato; vero anche se era gia' uguale.
	 *
	 * @param array<string, mixed> $stato Stato.
	 * @return bool
	 */
	private static function salva( array $stato ): bool {
		return self::stato() === $stato || update_option( self::OPZIONE, $stato, false );
	}

	/**
	 * A che punto e' la preparazione.
	 *
	 * @param array<string, mixed>|null $stato    Stato, o nulla se si e' appena ricominciato.
	 * @param string                    $percorso Backup.
	 * @return array{pronta: bool, voci_fatte: int, voci: int, byte_fatti: int, byte: int}
	 */
	private static function avanzamento( ?array $stato, string $percorso ): array {
		$voci = 0;

		if ( SorgenteSito::e_sito( $percorso ) ) {
			$voci = count( (array) SorgenteSito::elenco() );
		} elseif ( class_exists( '\ZipArchive' ) ) {
			$archivio = new \ZipArchive();

			if ( true === $archivio->open( $percorso, \ZipArchive::RDONLY ) ) {
				$voci = $archivio->count();
				$archivio->close();
			}
		}

		return array(
			'pronta'     => null !== $stato && 'pronta' === $stato['fase'],
			'voci_fatte' => null === $stato ? 0 : (int) $stato['posizione'],
			'voci'       => $voci,
			'byte_fatti' => null === $stato ? 0 : (int) $stato['letti'],
			'byte'       => null === $stato ? ( SorgenteSito::e_sito( $percorso ) ? SorgenteSito::byte() : (int) filesize( $percorso ) ) : (int) $stato['byte'],
		);
	}

	/**
	 * Il legame della sorgente: dell'archivio, o della cartella di questo sito.
	 *
	 * @param string $percorso Backup, o il segno di questo sito.
	 * @return string|null
	 */
	private static function legame( string $percorso ): ?string {
		return SorgenteSito::e_sito( $percorso ) ? SorgenteSito::legame() : LettoreBackup::legame( $percorso );
	}

	/**
	 * Un blocco delle voci: dell'archivio, o dei file della cartella di questo sito.
	 *
	 * @param string                                                         $percorso Backup, o il segno di questo sito.
	 * @param int                                                            $da       Prima posizione.
	 * @param array<string, array{impronta: string, byte: int, indice: int}> $file     File gia' letti.
	 * @param array<int, array{nome: string, byte: int, indice: int}>        $sql      File SQL gia' trovati.
	 * @param float|null                                                     $scadenza Istante oltre il quale ci si ferma.
	 * @return array<string, mixed>|\WP_Error
	 */
	private static function prepara_voci( string $percorso, int $da, array $file, array $sql, ?float $scadenza ) {
		if ( SorgenteSito::e_sito( $percorso ) ) {
			return SorgenteSito::prepara_voci( $da, $file, $scadenza, self::$limiti_di_prova['voci'] );
		}

		return LettoreBackup::prepara_voci( $percorso, $da, $file, $sql, $scadenza, self::$limiti_di_prova['voci'] );
	}

	/**
	 * L'errore della preparazione non salvata.
	 *
	 * @return \WP_Error
	 */
	private static function errore_non_salvata(): \WP_Error {
		return new \WP_Error( 'albo_importazione_preparazione_non_salvata', __( 'La preparazione del backup non si e\' salvata nella banca dati. Non si e\' scritto nessun atto; si riprova.', 'albo-pretorio-pa' ) );
	}
}
