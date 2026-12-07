<?php
/**
 * La lettura diretta dell'albo di provenienza installato sullo stesso sito (ALBO-35).
 *
 * Quando il plugin "Albo Pretorio On line" e' installato sullo stesso sito,
 * le sue tabelle stanno nella stessa banca dati e i suoi documenti nella
 * cartella `AllegatiAttiAlboPretorio` dei caricamenti. Non serve passare dal
 * backup: si leggono direttamente, e ne viene la stessa cosa che il lettore
 * del backup ricava da un archivio, con la stessa forma. Rapporto, avvio,
 * blocchi e controlli dell'importazione restano quelli di sempre.
 *
 * **Sola lettura.** Questa classe non scrive niente nelle tabelle ne' nella
 * cartella dell'albo di provenienza: legge righe, impostazioni e file.
 *
 * **I file.** Si elencano dalla cartella, mai dai percorsi scritti nella
 * banca dati: il percorso registrato serve solo a trovare il file nell'elenco,
 * come per un archivio. Le impronte si calcolano una volta, a blocchi, dalla
 * preparazione (`PreparazioneBackup`), e valgono finche' la cartella resta
 * quella: lo dice il legame, cioe' nome, dimensione e data di modifica di ogni
 * file. Quando un file si copia per l'importazione si ricontrolla la sua
 * impronta.
 *
 * **Il riconoscimento.** L'impronta della sorgente unisce il legame della
 * cartella, il contenuto delle tabelle e le sole impostazioni che l'analisi usa
 * (la numerazione): cambia se cambia un file della cartella o una riga
 * dell'albo di provenienza, per esempio un atto pubblicato li' durante
 * l'importazione. In quel caso l'importazione si ferma come per un backup
 * cambiato. Le altre impostazioni si leggono ma restano fuori dall'impronta:
 * l'albo di provenienza ne riscrive alcune senza pubblicare nulla (versione,
 * avviso chiuso da un addetto), e fermare l'importazione per quelle non
 * servirebbe a niente.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Tabelle e cartella dell'albo di provenienza sullo stesso sito, in sola lettura.
 */
final class SorgenteSito {

	/**
	 * Il segno che, al posto del percorso di un backup, indica questa sorgente.
	 *
	 * Non e' un percorso: non comincia con una barra e non nomina un file.
	 *
	 * @var string
	 */
	const PERCORSO = 'albo-pretorio-on-line:questo-sito';

	/**
	 * Il valore della scelta nel modulo: non finisce con ".zip", quindi non e' il nome di un backup.
	 *
	 * @var string
	 */
	const NOME = 'questo-sito';

	/**
	 * La cartella dei documenti dell'albo di provenienza, dentro i caricamenti.
	 *
	 * @var string
	 */
	const CARTELLA = 'AllegatiAttiAlboPretorio';

	/**
	 * Le impostazioni dell'albo di provenienza che entrano nell'impronta: solo
	 * quelle che l'analisi usa (la numerazione, in `AnalisiImportazione`). Le
	 * altre cambiano anche senza pubblicare nulla, per esempio quando un addetto
	 * chiude un avviso.
	 */
	const OPZIONI_USATE = array( 'opt_AP_AnnoProgressivo', 'opt_AP_NumeroProgressivo' );

	/**
	 * Il codice d'errore di MySQL e MariaDB per una tabella che non esiste (ER_NO_SUCH_TABLE).
	 */
	const TABELLA_INESISTENTE = 1146;

	/**
	 * Vero se il percorso indica questa sorgente.
	 *
	 * @param string $percorso Percorso, o segno.
	 * @return bool
	 */
	public static function e_sito( string $percorso ): bool {
		return self::PERCORSO === $percorso;
	}

	/**
	 * Il percorso della cartella dei documenti dell'albo di provenienza.
	 *
	 * @return string
	 */
	public static function cartella(): string {
		$caricamenti = wp_upload_dir( null, false );

		return wp_normalize_path( untrailingslashit( (string) $caricamenti['basedir'] ) . '/' . self::CARTELLA );
	}

	/**
	 * Il nome di una tabella dell'albo di provenienza in questa banca dati.
	 *
	 * @param string $tabella Nome senza prefisso.
	 * @return string
	 */
	private static function tabella( string $tabella ): string {
		global $wpdb;

		return $wpdb->prefix . $tabella;
	}

	/**
	 * Vero se in questa banca dati c'e' la tabella degli atti dell'albo di provenienza.
	 *
	 * @return bool
	 */
	public static function presente(): bool {
		return is_array( self::colonne( 'albopretorio_atti' ) );
	}

	/**
	 * Le colonne di una tabella, nell'ordine della tabella.
	 *
	 * **Chi manca e chi non si legge sono due risposte diverse.** Una tabella
	 * che non c'e' e' attesa (le versioni vecchie non hanno tutte le tabelle) e
	 * vale nullo; qualunque altro errore (permessi, tabella rovinata,
	 * connessione caduta) vale falso, e chi legge si ferma invece di andare
	 * avanti senza quei dati. L'assenza si riconosce dal codice d'errore della
	 * banca dati, "tabella inesistente", e non dal risultato vuoto.
	 *
	 * @param string $tabella Nome senza prefisso.
	 * @return array<int, string>|null|false Le colonne; nullo se la tabella non c'e'; falso se non si legge.
	 */
	private static function colonne( string $tabella ) {
		global $wpdb;

		// Una tabella che non c'e' e' la risposta attesa su un sito senza l'albo di provenienza: non e' un errore da scrivere nel registro del server.
		$zitto  = $wpdb->suppress_errors( true );
		$campi  = Lettura::righe( $wpdb->prepare( 'SHOW COLUMNS FROM %i', self::tabella( $tabella ) ), array( 'Field' ) );
		$codice = $wpdb->dbh instanceof \mysqli ? mysqli_errno( $wpdb->dbh ) : 0; // phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_errno -- serve il codice dell'errore, che wpdb non espone, per distinguere la tabella assente da quella che non si legge.
		$wpdb->suppress_errors( $zitto );

		if ( null === $campi ) {
			return self::TABELLA_INESISTENTE === $codice ? null : false;
		}

		if ( array() === $campi ) {
			return false;
		}

		return array_map(
			static function ( array $campo ): string {
				return (string) $campo['Field'];
			},
			$campi
		);
	}

	/**
	 * Legge tabelle e impostazioni, con le impronte dei file gia' preparate.
	 *
	 * La forma e' quella di `LettoreBackup::leggi()`: chi analizza non vede
	 * differenze. In piu' c'e' `impronta_sorgente`, che riconosce quanto letto.
	 *
	 * @param array<string, mixed>|null $preparate Impronte dei file della cartella, da `PreparazioneBackup::preparate()`.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function leggi( ?array $preparate ) {
		global $wpdb;

		if ( null === $preparate ) {
			return self::errore( __( 'le impronte dei documenti della cartella non sono pronte, o la cartella e\' cambiata. Si rilegge dal modulo qui sopra, che le prepara di nuovo.', 'albo-pretorio-pa' ) );
		}

		$tabelle = array();
		$colonne = array();

		foreach ( LettoreBackup::TABELLE as $tabella ) {
			$campi = self::colonne( $tabella );

			if ( false === $campi ) {
				return self::errore(
					sprintf(
						/* translators: %s: nome della tabella. */
						__( 'la tabella %s c\'e\' ma non si legge.', 'albo-pretorio-pa' ),
						self::tabella( $tabella )
					)
				);
			}

			if ( null === $campi ) {
				// La tabella degli atti deve esserci; le altre mancano nelle versioni vecchie, come in un backup.
				if ( 'albopretorio_atti' === $tabella ) {
					return self::errore( __( 'in questo sito non c\'e\' la tabella degli atti di Albo Pretorio On line.', 'albo-pretorio-pa' ) );
				}

				continue;
			}

			$righe = Lettura::righe( $wpdb->prepare( 'SELECT * FROM %i', self::tabella( $tabella ) ), $campi );
			$wpdb->flush();

			if ( null === $righe ) {
				return self::errore(
					sprintf(
						/* translators: %s: nome della tabella. */
						__( 'la tabella %s non si legge.', 'albo-pretorio-pa' ),
						self::tabella( $tabella )
					)
				);
			}

			$colonne[ $tabella ] = $campi;
			$tabelle[ $tabella ] = array_map( array( self::class, 'riga' ), $righe );
		}

		$impostazioni = Lettura::righe(
			$wpdb->prepare( 'SELECT option_name, option_value FROM %i WHERE option_name LIKE %s ORDER BY option_name', $wpdb->options, $wpdb->esc_like( LettoreBackup::PREFISSO_OPZIONI ) . '%' ),
			array( 'option_name', 'option_value' )
		);
		$wpdb->flush();

		if ( null === $impostazioni ) {
			return self::errore( __( 'le impostazioni di Albo Pretorio On line non si leggono.', 'albo-pretorio-pa' ) );
		}

		$opzioni = array();

		foreach ( $impostazioni as $impostazione ) {
			$opzioni[ (string) $impostazione['option_name'] ] = null === $impostazione['option_value'] ? null : (string) $impostazione['option_value'];
		}

		$file        = array();
		$illeggibili = array();

		foreach ( $preparate['file'] as $nome => $voce ) {
			// L'impronta vuota e' quella di un file che la preparazione non ha potuto leggere.
			if ( '' === (string) $voce['impronta'] ) {
				$illeggibili[] = (string) $nome;

				continue;
			}

			$file[ (string) $nome ] = array(
				'impronta' => (string) $voce['impronta'],
				'byte'     => (int) $voce['byte'],
			);
		}

		return array(
			'tabelle'           => $tabelle,
			'colonne'           => $colonne,
			'opzioni'           => $opzioni,
			'prefisso'          => $wpdb->prefix,
			'ignorate'          => array(),
			'file'              => $file,
			'illeggibili'       => $illeggibili,
			'sql'               => __( 'tabelle di Albo Pretorio On line di questo sito', 'albo-pretorio-pa' ),
			'zip'               => true,
			'impronta_sorgente' => self::impronta( (string) $preparate['impronta'], $tabelle, $colonne, $opzioni ),
		);
	}

	/**
	 * Una riga letta, con i valori come testo: la stessa forma delle righe di un backup.
	 *
	 * @param array<string, mixed> $riga Riga.
	 * @return array<string, string|null>
	 */
	private static function riga( array $riga ): array {
		foreach ( $riga as $colonna => $valore ) {
			$riga[ $colonna ] = null === $valore ? null : (string) $valore;
		}

		return $riga;
	}

	/**
	 * L'impronta di quanto letto: legame della cartella, tabelle, colonne e impostazioni usate.
	 *
	 * @param string                                          $legame  Legame della cartella, dalla preparazione.
	 * @param array<string, array<int, array<string, mixed>>> $tabelle Righe.
	 * @param array<string, array<int, string>>               $colonne Colonne.
	 * @param array<string, string|null>                      $opzioni Impostazioni.
	 * @return string
	 */
	private static function impronta( string $legame, array $tabelle, array $colonne, array $opzioni ): string {
		$opzioni = array_intersect_key( $opzioni, array_flip( self::OPZIONI_USATE ) );
		ksort( $opzioni );

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- solo per calcolare un'impronta; i testi vecchi possono non essere UTF-8 valido, che la codifica JSON rifiuterebbe.
		return hash( 'sha256', 'sito' . "\n" . $legame . "\n" . hash( 'sha256', serialize( array( $tabelle, $colonne, $opzioni ) ) ) );
	}

	/**
	 * I file della cartella, per nome relativo alla cartella, con dimensione e data di modifica.
	 *
	 * Non si seguono i collegamenti, non si entra nei file e nelle cartelle che
	 * cominciano con un punto, e si salta il file `index.php` che l'albo di
	 * provenienza mette nella cartella per chiuderne l'elenco. Una cartella che
	 * non c'e' non ha file.
	 *
	 * @return array<string, array{byte: int, data: int}>|null Nullo se la cartella non si legge.
	 */
	public static function elenco(): ?array {
		$cartella = self::cartella();

		if ( ! file_exists( $cartella ) ) {
			return array();
		}

		if ( ! is_dir( $cartella ) || is_link( $cartella ) || ! is_readable( $cartella ) ) {
			return null;
		}

		$file = array();

		try {
			$scorri = new \RecursiveIteratorIterator(
				new \RecursiveCallbackFilterIterator(
					new \RecursiveDirectoryIterator( $cartella, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_FILEINFO ),
					static function ( \SplFileInfo $voce ): bool {
						return ! str_starts_with( $voce->getFilename(), '.' ) && ! $voce->isLink();
					}
				)
			);

			foreach ( $scorri as $voce ) {
				if ( ! $voce instanceof \SplFileInfo || ! $voce->isFile() ) {
					continue;
				}

				// Si normalizza solo la radice, gia' fatta in `cartella()`: il nome resta com'e' sul disco. Su Linux la barra
				// rovescia e' un carattere ammesso nel nome di un file, e trasformarla in barra porterebbe a un file che non c'e'.
				$nome = substr( $voce->getPathname(), strlen( $cartella ) + 1 );

				if ( '\\' === DIRECTORY_SEPARATOR ) {
					// Dove la barra rovescia separa le cartelle non puo' stare in un nome: solo li' e' sicuro portarla a barra.
					$nome = str_replace( '\\', '/', $nome );
				}

				if ( 'index.php' === $nome ) {
					continue;
				}

				if ( count( $file ) >= LettoreBackup::FILE_MASSIMI ) {
					return null;
				}

				$file[ $nome ] = array(
					'byte' => (int) $voce->getSize(),
					'data' => (int) $voce->getMTime(),
				);
			}
		} catch ( \Throwable $errore ) {
			return null;
		}

		ksort( $file, SORT_STRING );

		return $file;
	}

	/**
	 * Il legame fra le impronte preparate e la cartella: nome, dimensione e data di ogni file.
	 *
	 * Come per l'archivio, non vede un file riscritto con lo stesso nome, la
	 * stessa dimensione e la stessa data: puo' farlo solo chi scrive sul disco
	 * del server. Il file copiato per l'importazione si ricontrolla comunque.
	 *
	 * @return string|null Nullo se la cartella non si legge.
	 */
	public static function legame(): ?string {
		$elenco = self::elenco();

		if ( null === $elenco ) {
			return null;
		}

		$contesto = hash_init( 'sha256' );
		hash_update( $contesto, 'cartella' . "\n" . count( $elenco ) . "\n" );

		foreach ( $elenco as $nome => $voce ) {
			hash_update( $contesto, wp_json_encode( array( (string) $nome, $voce['byte'], $voce['data'] ) ) . "\n" );
		}

		return hash_final( $contesto );
	}

	/**
	 * La dimensione di tutti i file della cartella, in byte.
	 *
	 * @return int
	 */
	public static function byte(): int {
		return (int) array_sum( array_column( (array) self::elenco(), 'byte' ) );
	}

	/**
	 * Un blocco della preparazione: le impronte dei file della cartella da una posizione, entro una scadenza.
	 *
	 * La forma della risposta e' quella di `LettoreBackup::prepara_voci()`.
	 * Il primo file del blocco si prova sempre, anche a tempo gia' finito, e se
	 * ne legge almeno un pezzo: un blocco o avanza, o dice quale file non sta nel
	 * tempo (`a_meta`).
	 *
	 * @param int                                                            $da       Prima posizione da leggere.
	 * @param array<string, array{impronta: string, byte: int, indice: int}> $file     File gia' letti.
	 * @param float|null                                                     $scadenza Istante oltre il quale ci si ferma; nullo senza limite.
	 * @param int|null                                                       $massimo  File al piu', per le prove; nullo senza limite.
	 * @return array{posizione: int, finito: bool, file: array<string, array{impronta: string, byte: int, indice: int}>, sql: array<int, mixed>, a_meta: string|null, voci: int}|\WP_Error
	 */
	public static function prepara_voci( int $da, array $file, ?float $scadenza, ?int $massimo = null ) {
		$elenco = self::elenco();

		if ( null === $elenco ) {
			return self::errore( __( 'la cartella dei documenti di Albo Pretorio On line non si legge.', 'albo-pretorio-pa' ) );
		}

		$nomi   = array_keys( $elenco );
		$quanti = count( $nomi );
		$fatte  = 0;
		$fermo  = static function ( int $posizione, array $file, ?string $a_meta ) use ( $quanti ): array {
			return array(
				'posizione' => $posizione,
				'finito'    => false,
				'file'      => $file,
				'sql'       => array(),
				'a_meta'    => $a_meta,
				'voci'      => $quanti,
			);
		};

		for ( $indice = $da; $indice < $quanti; $indice++ ) {
			if ( ( $fatte > 0 && null !== $scadenza && microtime( true ) > $scadenza ) || ( null !== $massimo && $fatte >= $massimo ) ) {
				return $fermo( $indice, $file, null );
			}

			++$fatte;
			$nome     = (string) $nomi[ $indice ];
			$impronta = self::impronta_file( self::cartella() . '/' . $nome, $scadenza );

			if ( false === $impronta ) {
				return $fermo( $indice, $file, $nome );
			}

			// Un file che non si legge non ferma la lettura: resta con l'impronta vuota, il rapporto lo nomina e non si porta.
			$file[ $nome ] = array(
				'impronta' => null === $impronta ? '' : $impronta,
				'byte'     => $elenco[ $nome ]['byte'],
				'indice'   => $indice,
			);
		}

		return array(
			'posizione' => $quanti,
			'finito'    => true,
			'file'      => $file,
			'sql'       => array(),
			'a_meta'    => null,
			'voci'      => $quanti,
		);
	}

	/**
	 * Vero se un file preparato come illeggibile (impronta vuota) ora si apre.
	 *
	 * @param array<string, array{impronta: string, byte: int, indice: int}> $file Impronte preparate.
	 * @return bool
	 */
	public static function si_riapre( array $file ): bool {
		foreach ( $file as $nome => $voce ) {
			if ( '' !== $voce['impronta'] ) {
				continue;
			}

			$percorso = self::cartella() . '/' . $nome;
			$flusso   = is_file( $percorso ) && ! is_link( $percorso ) ? @fopen( $percorso, 'rb' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- prova di apertura in sola lettura; un file che non si apre e' il caso atteso.

			if ( false !== $flusso ) {
				fclose( $flusso ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- chiusura del flusso aperto qui.

				return true;
			}
		}

		return false;
	}

	/**
	 * L'impronta SHA-256 di un file, letto a pezzi, con almeno un pezzo anche a tempo finito.
	 *
	 * @param string     $percorso File.
	 * @param float|null $scadenza Istante oltre il quale ci si ferma.
	 * @return string|false|null L'impronta; falso se il tempo e' finito a meta'; nullo se il file non si legge.
	 */
	private static function impronta_file( string $percorso, ?float $scadenza ) {
		// Un file che non si apre e' un caso previsto, che il rapporto nomina: niente avviso di PHP.
		$flusso = is_file( $percorso ) && ! is_link( $percorso ) ? @fopen( $percorso, 'rb' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- lettura in sola lettura, a pezzi.

		if ( false === $flusso ) {
			return null;
		}

		$contesto = hash_init( 'sha256' );

		try {
			while ( ! feof( $flusso ) ) {
				$pezzo = fread( $flusso, LettoreBackup::PEZZO ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- lettura a pezzi di un file locale.

				if ( false === $pezzo ) {
					return null;
				}

				hash_update( $contesto, $pezzo );

				if ( null !== $scadenza && microtime( true ) > $scadenza && ! feof( $flusso ) ) {
					return false;
				}
			}
		} finally {
			fclose( $flusso ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- chiusura del flusso aperto qui.
		}

		return hash_final( $contesto );
	}

	/**
	 * Copia un file della cartella in un file temporaneo, controllandone l'impronta.
	 *
	 * Il nome arriva dall'elenco della cartella, attraverso il rapporto: si
	 * accetta solo un nome relativo, senza risalite, che porti a un file vero
	 * dentro la cartella.
	 *
	 * @param string $nome   Nome del file, relativo alla cartella.
	 * @param string $atteso Impronta attesa.
	 * @return string|\WP_Error Percorso del file temporaneo.
	 */
	public static function copia( string $nome, string $atteso ) {
		$errore   = new \WP_Error( 'albo_importazione_estrazione', __( 'L\'atto non e\' stato importato: un suo file non si e\' copiato dalla cartella dei documenti di Albo Pretorio On line.', 'albo-pretorio-pa' ) );
		$cartella = realpath( self::cartella() );
		$percorso = self::cartella() . '/' . $nome;
		$vero     = realpath( $percorso );

		if ( '' === $nome || str_contains( $nome, "\0" ) || str_starts_with( $nome, '/' ) || in_array( '..', explode( '/', $nome ), true ) || false === $cartella || false === $vero || ! str_starts_with( wp_normalize_path( $vero ), wp_normalize_path( $cartella ) . '/' ) || is_link( $percorso ) || ! is_file( $vero ) ) {
			return $errore;
		}

		$temporaneo = wp_tempnam( wp_basename( $nome ) );

		if ( '' === $temporaneo ) {
			return $errore;
		}

		// Il temporaneo passa a chi chiama solo con il file intero: ogni altra uscita lo cancella qui.
		$riuscito = false;
		$flusso   = false;
		$uscita   = false;

		try {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- copia a pezzi di un file che puo' essere grande.
			$flusso = fopen( $vero, 'rb' );
			$uscita = fopen( $temporaneo, 'wb' );

			if ( false === $flusso || false === $uscita ) {
				return $errore;
			}

			$calcolo = hash_init( 'sha256' );

			while ( ! feof( $flusso ) ) {
				$pezzo = fread( $flusso, LettoreBackup::PEZZO );

				if ( false === $pezzo || strlen( $pezzo ) !== fwrite( $uscita, $pezzo ) ) {
					return $errore;
				}

				hash_update( $calcolo, $pezzo );
			}
			// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

			if ( ! hash_equals( $atteso, hash_final( $calcolo ) ) ) {
				return $errore;
			}

			$riuscito = true;

			return $temporaneo;
		} finally {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- chiusura dei flussi aperti qui.
			if ( is_resource( $flusso ) ) {
				fclose( $flusso );
			}

			if ( is_resource( $uscita ) ) {
				fclose( $uscita );
			}
			// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fclose

			if ( ! $riuscito && file_exists( $temporaneo ) ) {
				wp_delete_file( $temporaneo );
			}
		}
	}

	/**
	 * L'errore di lettura della sorgente.
	 *
	 * @param string $motivo Motivo.
	 * @return \WP_Error
	 */
	private static function errore( string $motivo ): \WP_Error {
		return new \WP_Error(
			'albo_importazione_lettura',
			sprintf(
				/* translators: %s: motivo. */
				__( 'Albo Pretorio On line di questo sito non si legge: %s', 'albo-pretorio-pa' ),
				$motivo
			)
		);
	}
}
