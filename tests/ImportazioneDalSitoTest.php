<?php
/**
 * L'importazione diretta da Albo Pretorio On line installato sullo stesso sito:
 * righe A-372..A-376 e A-383..A-385 (ALBO-35).
 *
 * Le tabelle del plugin di provenienza stanno nella stessa banca dati, con il
 * prefisso del sito; i documenti nella cartella `AllegatiAttiAlboPretorio` dei
 * caricamenti, anche in sottocartelle per anno e mese. Le tabelle di prova
 * sono temporanee, come ogni tabella creata dentro la suite di WordPress.
 *
 * L'orologio e' fissato a mezzanotte e mezza del 16 ottobre 2041 nel fuso del
 * sito; la partenza dichiarata per il 2041 e' 40. Gli atti, per numero interno:
 *
 * - 1: 10/2041, scaduto, il documento in una sottocartella per anno e mese: si porta;
 * - 2: 12/2041, scaduto, due allegati e nessun documento: si porta, principale da scegliere;
 * - 3: 13/2041, scaduto, il file registrato fuori dalla cartella: non si porta;
 * - 4: 14/2041, scaduto, il file e' un collegamento a un file fuori dalla cartella: non si porta;
 * - 5: bozza: non si porta.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa\Tests;

use AlboPretorioPa\Importazione;
use AlboPretorioPa\PreparazioneBackup;
use AlboPretorioPa\Passaggi;
use AlboPretorioPa\Repertorio;
use AlboPretorioPa\SchermataImportazione;
use AlboPretorioPa\SorgenteSito;

use const AlboPretorioPa\META_ORIGINE_IMPORTAZIONE;

/**
 * Le tabelle e la cartella dello stesso sito, lette senza backup.
 */
class ImportazioneDalSitoTest extends \WP_UnitTestCase {

	use FlussoDiProva;
	use BackupDiProva;

	/**
	 * I file della cartella, per nome relativo alla cartella, con il contenuto.
	 */
	private const FILE = array(
		'2041/09/delibera-10.pdf' => '%PDF-1.4 delibera dieci',
		'allegato-primo.pdf'      => '%PDF-1.4 allegato primo',
		'allegato-secondo.pdf'    => '%PDF-1.4 allegato secondo',
	);

	/**
	 * Il file fuori dalla cartella a cui punta il collegamento.
	 *
	 * @var string
	 */
	private string $fuori = '';

	/**
	 * Le tabelle temporanee create dalla prova.
	 *
	 * @var array<int, string>
	 */
	private array $tabelle = array();

	/**
	 * L'istante di arrivo della richiesta prima della prova, da rimettere.
	 *
	 * @var float|null
	 */
	private ?float $inizio_richiesta = null;

	/**
	 * Prepara il flusso, la partenza del 2041, l'orologio, le tabelle e la cartella.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->inizio_richiesta = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : null;

		$this->prepara_flusso();

		$this->assertTrue( Repertorio::dichiara( 40, $this->amministratore, Passaggi::ora() ), 'Precondizione: la partenza del 2041 si corregge.' );
		$this->considera_confermato();
		$this->fissa_orologi( '2041-10-16 00:30:00' );
		set_current_screen( 'dashboard' );
		delete_option( Importazione::OPZIONE );
		PreparazioneBackup::cancella();
		$this->togli_cartella();

		$valore = new \ReflectionProperty( Importazione::class, 'dentro_altra_transazione' );
		$valore->setAccessible( true );
		$valore->setValue( null, true );
	}

	/**
	 * Ripristina lo stato.
	 */
	public function tear_down(): void {
		global $wpdb;

		foreach ( $this->tabelle as $tabella ) {
			$wpdb->query( 'DROP TABLE IF EXISTS `' . $tabella . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prova: tabella creata qui.
		}

		$this->tabelle = array();
		$this->togli_cartella();

		if ( '' !== $this->fuori && is_file( $this->fuori ) ) {
			unlink( $this->fuori );
		}

		SchermataImportazione::fissa_limite_tempo( null );
		PreparazioneBackup::fissa_limiti( null, null );
		PreparazioneBackup::cancella();
		delete_option( Importazione::OPZIONE );

		if ( null === $this->inizio_richiesta ) {
			unset( $_SERVER['REQUEST_TIME_FLOAT'] );
		} else {
			$_SERVER['REQUEST_TIME_FLOAT'] = $this->inizio_richiesta;
		}

		$valore = new \ReflectionProperty( Importazione::class, 'dentro_altra_transazione' );
		$valore->setAccessible( true );
		$valore->setValue( null, false );

		$this->togli_temporanei();
		$GLOBALS['current_screen'] = null;
		$this->smonta_flusso();

		parent::tear_down();
	}

	/**
	 * Toglie la cartella dei documenti di prova, con tutto quello che contiene.
	 */
	private function togli_cartella(): void {
		$cartella = SorgenteSito::cartella();

		if ( ! is_dir( $cartella ) ) {
			return;
		}

		$voci = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $cartella, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST );

		foreach ( $voci as $voce ) {
			if ( $voce->isDir() && ! $voce->isLink() ) {
				rmdir( $voce->getPathname() );
			} else {
				unlink( $voce->getPathname() );
			}
		}

		rmdir( $cartella );
	}

	/**
	 * Le tabelle di prova: quelle minime, con gli atti e gli allegati dell'elenco in testa.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	private function tabelle_di_prova(): array {
		$scaduto = array(
			'DataInizio' => '2041-09-01',
			'DataFine'   => '2041-09-16',
		);
		$fuori   = '/var/www/vecchio/wp-content/uploads/AllegatiAttiAlboPretorio/';

		return $this->tabelle_vecchie(
			array(
				$this->atto_vecchio(
					$scaduto + array(
						'IdAtto'  => 1,
						'Numero'  => 10,
						'Oggetto' => 'Delibera dieci',
					)
				),
				$this->atto_vecchio(
					$scaduto + array(
						'IdAtto'  => 2,
						'Numero'  => 12,
						'Oggetto' => 'Atto con due allegati',
					)
				),
				$this->atto_vecchio(
					$scaduto + array(
						'IdAtto'  => 3,
						'Numero'  => 13,
						'Oggetto' => 'Atto con il file fuori dalla cartella',
					)
				),
				$this->atto_vecchio(
					$scaduto + array(
						'IdAtto'  => 4,
						'Numero'  => 14,
						'Oggetto' => 'Atto con il file collegato',
					)
				),
				$this->atto_vecchio(
					array(
						'IdAtto'  => 5,
						'Numero'  => 0,
						'Oggetto' => 'Bozza',
					)
				),
			),
			array(
				$this->allegato_vecchio(
					array(
						'IdAllegato' => 1,
						'IdAtto'     => 1,
						'Allegato'   => $fuori . '2041/09/delibera-10.pdf',
						'Impronta'   => hash( 'sha256', self::FILE['2041/09/delibera-10.pdf'] ),
					)
				),
				$this->allegato_vecchio(
					array(
						'IdAllegato' => 2,
						'IdAtto'     => 2,
						'Allegato'   => $fuori . 'allegato-primo.pdf',
						'Natura'     => 'A',
					)
				),
				$this->allegato_vecchio(
					array(
						'IdAllegato' => 3,
						'IdAtto'     => 2,
						'Allegato'   => $fuori . 'allegato-secondo.pdf',
						'Natura'     => 'A',
					)
				),
				$this->allegato_vecchio(
					array(
						'IdAllegato' => 4,
						'IdAtto'     => 3,
						'Allegato'   => '/var/www/vecchio/wp-config.php',
					)
				),
				$this->allegato_vecchio(
					array(
						'IdAllegato' => 5,
						'IdAtto'     => 4,
						'Allegato'   => $fuori . 'collegato.pdf',
					)
				),
			)
		);
	}

	/**
	 * Crea le tabelle di Albo Pretorio On line in questa banca dati, con le righe date.
	 *
	 * @param array<string, array<int, array<string, mixed>>> $tabelle Righe, per tabella senza prefisso.
	 */
	private function crea_tabelle( array $tabelle ): void {
		global $wpdb;

		$schema = $this->schema_vecchio();

		foreach ( $tabelle as $tabella => $righe ) {
			$nome        = $wpdb->prefix . $tabella;
			$definizioni = array();

			foreach ( $schema[ $tabella ] as $colonna => $tipo ) {
				$definizioni[] = '`' . $colonna . '` ' . $tipo;
			}

			$definizioni[] = 'PRIMARY KEY (`' . array_key_first( $schema[ $tabella ] ) . '`)';

			// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prova: tabelle di Albo Pretorio On line, temporanee dentro la suite.
			$wpdb->query( 'DROP TABLE IF EXISTS `' . $nome . '`' );
			$this->assertNotFalse( $wpdb->query( 'CREATE TABLE `' . $nome . '` (' . implode( ', ', $definizioni ) . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' ) );
			// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery

			$this->tabelle[] = $nome;

			foreach ( $righe as $riga ) {
				$this->inserisci( $nome, $riga );
			}
		}
	}

	/**
	 * Una riga in una tabella di prova, con lo zero nella chiave scritto com'e'.
	 *
	 * @param string               $nome Tabella.
	 * @param array<string, mixed> $riga Riga.
	 */
	private function inserisci( string $nome, array $riga ): void {
		global $wpdb;

		$modo = (string) $wpdb->get_var( 'SELECT @@SESSION.sql_mode' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- prova.
		$wpdb->query( "SET SESSION sql_mode = CONCAT(@@SESSION.sql_mode, ',NO_AUTO_VALUE_ON_ZERO')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- prova: l'ente zero di Albo Pretorio On line.
		$this->assertNotFalse( $wpdb->insert( $nome, $riga ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- prova: riga di Albo Pretorio On line.
		$wpdb->query( $wpdb->prepare( 'SET SESSION sql_mode = %s', $modo ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- prova.
	}

	/**
	 * La cartella dei documenti, con i file di prova e un collegamento a un file fuori.
	 */
	private function crea_cartella(): void {
		$cartella = SorgenteSito::cartella();

		foreach ( self::FILE as $nome => $contenuto ) {
			wp_mkdir_p( dirname( $cartella . '/' . $nome ) );
			$this->assertNotFalse( file_put_contents( $cartella . '/' . $nome, $contenuto ) );
		}

		// Le protezioni che Albo Pretorio On line mette nella cartella: non sono documenti.
		file_put_contents( $cartella . '/.htaccess', 'Deny from all' );
		file_put_contents( $cartella . '/index.php', '<?php // Silenzio.' );

		$this->fuori = $this->temporaneo( '.pdf' );
		file_put_contents( $this->fuori, '%PDF-1.4 fuori dalla cartella' );
		$this->assertTrue( symlink( $this->fuori, $cartella . '/collegato.pdf' ) );
	}

	/**
	 * Tabelle, impostazioni e cartella di prova al loro posto.
	 */
	private function sorgente(): void {
		$this->crea_tabelle( $this->tabelle_di_prova() );
		$this->crea_cartella();
		update_option( 'opt_AP_NumeroProgressivo', '15' );
		update_option( 'opt_AP_AnnoProgressivo', '2041' );
	}

	/**
	 * L'invio della lettura a secco dalla schermata, con la scelta indicata.
	 *
	 * @param string $nome Scelta.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function leggi_dalla_schermata( string $nome = SorgenteSito::NOME ) {
		return SchermataImportazione::da_invio(
			array(
				SchermataImportazione::CAMPO_GETTONE  => wp_create_nonce( SchermataImportazione::AZIONE ),
				SchermataImportazione::CAMPO_PRESENTE => $nome,
			),
			array()
		);
	}

	/**
	 * L'invio dell'avvio, con i numeri del rapporto attuale e l'impronta indicata.
	 *
	 * @param array<string, mixed> $rapporto Rapporto.
	 * @param string               $impronta Impronta della sorgente.
	 * @return array<string, mixed>
	 */
	private function invio_avvia( array $rapporto, string $impronta ): array {
		return array(
			SchermataImportazione::CAMPO_GETTONE_IMPORTA => wp_create_nonce( SchermataImportazione::AZIONE_IMPORTA ),
			SchermataImportazione::CAMPO_OPERAZIONE      => 'avvia',
			SchermataImportazione::CAMPO_PRESENTE        => SorgenteSito::NOME,
			SchermataImportazione::CAMPO_IMPRONTA        => $impronta,
			SchermataImportazione::CAMPO_ATTI            => (string) count( Importazione::selezione( $rapporto, false )['atti'] ),
			SchermataImportazione::CAMPO_VISIBILI        => (string) Importazione::selezione( $rapporto, true )['in_vista'],
			SchermataImportazione::CAMPO_CONFERMA        => '1',
		);
	}

	/**
	 * Il rapporto letto dalla schermata, gia' preparato.
	 *
	 * @return array<string, mixed>
	 */
	private function rapporto(): array {
		$rapporto = $this->leggi_dalla_schermata();

		$this->assertIsArray( $rapporto, is_wp_error( $rapporto ) ? $rapporto->get_error_message() : '' );
		$this->assertArrayNotHasKey( 'preparazione', $rapporto, 'Senza limiti la preparazione si fa nella stessa richiesta.' );

		return $rapporto;
	}

	/**
	 * Gli atti di questo albo che ricordano un'origine, per origine.
	 *
	 * @return array<string, int>
	 */
	private function importati(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- prova: si legge cio' che c'e' davvero nella banca dati.
		$righe = $wpdb->get_results( $wpdb->prepare( 'SELECT meta_value AS origine, post_id FROM %i WHERE meta_key = %s ORDER BY post_id', $wpdb->postmeta, META_ORIGINE_IMPORTAZIONE ), ARRAY_A );
		$atti  = array();

		foreach ( $righe as $riga ) {
			$atti[ (string) $riga['origine'] ] = (int) $riga['post_id'];
		}

		ksort( $atti, SORT_NATURAL );

		return $atti;
	}

	/**
	 * La fotografia della sorgente: righe di ogni tabella e impronta di ogni file della cartella.
	 *
	 * @return array<string, mixed>
	 */
	private function fotografia_sorgente(): array {
		global $wpdb;

		$foto = array();

		foreach ( $this->tabelle as $tabella ) {
			$foto[ $tabella ] = $wpdb->get_results( 'SELECT * FROM `' . $tabella . '`', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- prova.
		}

		$voci = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( SorgenteSito::cartella(), \FilesystemIterator::SKIP_DOTS ) );

		foreach ( $voci as $voce ) {
			$foto['file'][ $voce->getPathname() ] = hash_file( 'sha256', $voce->getPathname() );
		}

		ksort( $foto['file'] );

		return $foto;
	}

	/**
	 * A-372. Lo stesso albo letto dalle tabelle del sito e dal suo backup da' lo stesso rapporto.
	 */
	public function test_a372_stesso_rapporto_del_backup(): void {
		$this->sorgente();

		$tabelle = $this->tabelle_di_prova();
		$file    = self::FILE;

		$file['collegato.pdf'] = '%PDF-1.4 fuori dalla cartella';

		// Nel backup c'e' anche il collegato, letto come file: e' l'unica differenza voluta, e si toglie qui sotto.
		$zip    = $this->zip_vecchio(
			$this->sql_vecchio(
				$tabelle,
				array(
					'opt_AP_NumeroProgressivo' => '15',
					'opt_AP_AnnoProgressivo'   => '2041',
				),
				$GLOBALS['wpdb']->prefix
			),
			array_diff_key( $file, array( 'collegato.pdf' => true ) )
		);
		$backup = Importazione::rapporto( $zip );
		$sito   = $this->rapporto();

		$this->assertIsArray( $backup, is_wp_error( $backup ) ? $backup->get_error_message() : '' );

		foreach ( array( 'oggi', 'riepilogo', 'atti', 'categorie', 'numerazione', 'campi', 'orfani', 'segnalazioni', 'procedimento' ) as $parte ) {
			$this->assertArrayHasKey( $parte, $sito );
			$this->assertSame( $backup[ $parte ], $sito[ $parte ], 'Parte del rapporto: ' . $parte );
		}

		$this->assertSame( array( 'pacchetto', 'oggi', 'riepilogo', 'atti', 'categorie', 'numerazione', 'campi', 'orfani', 'segnalazioni', 'procedimento' ), array_keys( $sito ), 'Nessuna parte del rapporto resta fuori dal confronto.' );
		$this->assertCount( 5, $sito['atti'] );

		$this->assertTrue( $sito['pacchetto']['zip'], 'I documenti del sito sono verificabili come quelli di un archivio.' );
		$this->assertSame( $GLOBALS['wpdb']->prefix, $sito['pacchetto']['prefisso'] );

		$esiti = array();

		foreach ( $sito['atti'] as $atto ) {
			$esiti[ (string) $atto['id'] ] = Importazione::motivo( $atto, false )['codice'] ?? 'si_porta';
		}

		$this->assertSame( 'si_porta', $esiti['1'], 'Il documento in una sottocartella per anno e mese si trova.' );
		$this->assertSame( 'si_porta', $esiti['2'] );
		$this->assertNotSame( 'si_porta', $esiti['3'], 'Un percorso registrato fuori dalla cartella non porta a nessun file.' );
		$this->assertNotSame( 'si_porta', $esiti['4'], 'Un collegamento a un file fuori dalla cartella non e\' un documento.' );
		$this->assertNotSame( 'si_porta', $esiti['5'] );
	}

	/**
	 * A-373. Si importa direttamente: stessi atti e stessi file, e la sorgente non cambia; rilanciare non crea doppioni.
	 */
	public function test_a373_importazione_diretta(): void {
		$this->sorgente();

		$prima    = $this->fotografia_sorgente();
		$rapporto = $this->rapporto();
		$impronta = Importazione::impronta_backup( SorgenteSito::PERCORSO );

		$this->assertIsString( $impronta );

		$stato = SchermataImportazione::importazione_da_invio( $this->invio_avvia( $rapporto, $impronta ) );

		$this->assertIsArray( $stato, is_wp_error( $stato ) ? $stato->get_error_message() : '' );

		for ( $giri = 0; 'in_corso' === $stato['stato'] && $giri < 20; ++$giri ) {
			$stato = SchermataImportazione::importazione_da_invio(
				array(
					SchermataImportazione::CAMPO_GETTONE_IMPORTA => wp_create_nonce( SchermataImportazione::AZIONE_IMPORTA ),
					SchermataImportazione::CAMPO_OPERAZIONE      => 'continua',
				)
			);
		}

		$this->assertIsArray( $stato, is_wp_error( $stato ) ? $stato->get_error_message() : '' );
		$this->assertSame( 'finita', $stato['stato'] );
		$this->assertSame( array(), $stato['non_riusciti'] );
		$this->assertStringContainsString( 'questo sito', (string) $stato['backup'] );

		$importati = $this->importati();

		$this->assertSame( array( 1, 2 ), array_keys( $importati ) );

		$impronte = static function ( int $atto_id ): array {
			$documenti = array_merge( (array) \AlboPretorioPa\DocumentiAtto::principale( $atto_id ), \AlboPretorioPa\DocumentiAtto::ulteriori( $atto_id ) );

			return array_map(
				static function ( int $allegato ): string {
					return (string) hash_file( 'sha256', (string) get_attached_file( $allegato ) );
				},
				$documenti
			);
		};

		$this->assertSame( array( hash( 'sha256', self::FILE['2041/09/delibera-10.pdf'] ) ), $impronte( $importati['1'] ), 'Il documento arriva byte per byte.' );
		$this->assertSame( array( hash( 'sha256', self::FILE['allegato-primo.pdf'] ), hash( 'sha256', self::FILE['allegato-secondo.pdf'] ) ), $impronte( $importati['2'] ) );
		$this->assertSame( $prima, $this->fotografia_sorgente(), 'Le tabelle e la cartella di Albo Pretorio On line non sono cambiate.' );

		// Il rilancio non porta niente di nuovo.
		$di_nuovo = $this->rapporto();

		$this->assertSame( array(), Importazione::selezione( $di_nuovo, true )['atti'] );
		$this->assertSame( 2, $di_nuovo['riepilogo']['esiti']['importato'] );
	}

	/**
	 * A-374. Una sorgente cambiata ferma l'avvio e i blocchi; il rapporto si rifa' senza doppioni.
	 */
	public function test_a374_sorgente_cambiata(): void {
		global $wpdb;

		$this->sorgente();

		$rapporto = $this->rapporto();
		$impronta = (string) Importazione::impronta_backup( SorgenteSito::PERCORSO );

		// Fra il rapporto e la conferma si pubblica un atto in Albo Pretorio On line: l'avvio non parte.
		$this->inserisci(
			$wpdb->prefix . 'albopretorio_atti',
			$this->atto_vecchio(
				array(
					'IdAtto'  => 6,
					'Numero'  => 15,
					'Oggetto' => 'Pubblicato durante',
				)
			)
		);

		$stato = SchermataImportazione::importazione_da_invio( $this->invio_avvia( $rapporto, $impronta ) );

		$this->assertWPError( $stato );
		$this->assertSame( 'albo_importazione_rapporto_cambiato', $stato->get_error_code() );
		$this->assertNull( Importazione::stato() );

		// Rilettura e conferma; dopo il primo atto cambia un file della cartella: il blocco dopo si ferma.
		$rapporto = $this->rapporto();
		$impronta = (string) Importazione::impronta_backup( SorgenteSito::PERCORSO );

		$avviata = Importazione::avvia(
			SorgenteSito::PERCORSO,
			'sito',
			array(
				'impronta' => $impronta,
				'atti'     => count( Importazione::selezione( $rapporto, false )['atti'] ),
				'in_vista' => Importazione::selezione( $rapporto, true )['in_vista'],
			),
			true,
			false
		);

		$this->assertIsArray( $avviata, is_wp_error( $avviata ) ? $avviata->get_error_message() : '' );
		$this->assertIsArray( Importazione::prosegui( 1, microtime( true ) + 60 ) );
		$this->assertCount( 1, $this->importati() );

		file_put_contents( SorgenteSito::cartella() . '/allegato-primo.pdf', '%PDF-1.4 cambiato' );
		touch( SorgenteSito::cartella() . '/allegato-primo.pdf', time() + 10 );

		$fermo = Importazione::prosegui( 1, microtime( true ) + 60 );

		$this->assertWPError( $fermo );
		$this->assertSame( 'albo_importazione_backup_cambiato', $fermo->get_error_code() );
		$this->assertCount( 1, $this->importati(), 'Nessun atto si e\' scritto dopo il cambiamento.' );

		// Si interrompe e si riparte dal rapporto: l'atto gia' importato non si riporta.
		$this->assertIsArray( Importazione::interrompi() );

		$di_nuovo = $this->rapporto();

		$this->assertSame( 1, $di_nuovo['riepilogo']['esiti']['importato'] );
	}

	/**
	 * A-374. Le impostazioni che l'albo di provenienza riscrive senza pubblicare non fermano i blocchi; la numerazione si'.
	 */
	public function test_a374_impostazioni_che_non_contano(): void {
		$this->sorgente();
		update_option( 'opt_AP_AvvisoStorico', 'Si' );
		update_option( 'opt_AP_Versione', '4.13.0' );

		$rapporto = $this->rapporto();
		$impronta = (string) Importazione::impronta_backup( SorgenteSito::PERCORSO );

		$avviata = Importazione::avvia(
			SorgenteSito::PERCORSO,
			'sito',
			array(
				'impronta' => $impronta,
				'atti'     => count( Importazione::selezione( $rapporto, false )['atti'] ),
				'in_vista' => Importazione::selezione( $rapporto, true )['in_vista'],
			),
			true,
			false
		);

		$this->assertIsArray( $avviata, is_wp_error( $avviata ) ? $avviata->get_error_message() : '' );

		// Dopo la conferma un addetto chiude l'avviso e l'albo di provenienza annota una versione nuova: il blocco parte lo stesso.
		update_option( 'opt_AP_AvvisoStorico', 'No' );
		update_option( 'opt_AP_Versione', '4.13.1' );
		update_option( 'opt_AP_Impostazione_Nuova', 'qualsiasi' );

		$avanti = Importazione::prosegui( 1, microtime( true ) + 60 );

		$this->assertIsArray( $avanti, is_wp_error( $avanti ) ? $avanti->get_error_message() : '' );
		$this->assertCount( 1, $this->importati() );

		// Il contatore della numerazione invece entra nell'analisi: se cambia, il blocco dopo si ferma.
		update_option( 'opt_AP_NumeroProgressivo', '16' );

		$fermo = Importazione::prosegui( 1, microtime( true ) + 60 );

		$this->assertWPError( $fermo );
		$this->assertSame( 'albo_importazione_backup_cambiato', $fermo->get_error_code() );
		$this->assertCount( 1, $this->importati(), 'Nessun atto si e\' scritto dopo il cambiamento.' );
	}

	/**
	 * A-375. Si leggono solo i file veri dentro la cartella; nessun nome porta fuori.
	 */
	public function test_a375_solo_file_dentro_la_cartella(): void {
		$this->sorgente();

		$elenco = SorgenteSito::elenco();

		$this->assertSame( array( '2041/09/delibera-10.pdf', 'allegato-primo.pdf', 'allegato-secondo.pdf' ), array_keys( (array) $elenco ), 'Niente collegamenti, niente file che cominciano con un punto, niente index.php della cartella.' );

		$impronta = hash( 'sha256', '%PDF-1.4 fuori dalla cartella' );

		foreach ( array( 'collegato.pdf', '../' . wp_basename( $this->fuori ), '2041/../../' . wp_basename( $this->fuori ), $this->fuori, '' ) as $nome ) {
			$copia = SorgenteSito::copia( $nome, $impronta );

			$this->assertWPError( $copia, 'Nome rifiutato: ' . $nome );
			$this->assertSame( 'albo_importazione_estrazione', $copia->get_error_code() );
		}

		// Controllo positivo: un file della cartella si copia, con la sua impronta; con un'impronta diversa no.
		$buona = SorgenteSito::copia( '2041/09/delibera-10.pdf', hash( 'sha256', self::FILE['2041/09/delibera-10.pdf'] ) );

		$this->assertIsString( $buona );
		$this->assertSame( self::FILE['2041/09/delibera-10.pdf'], file_get_contents( $buona ) );
		unlink( $buona );
		$this->assertWPError( SorgenteSito::copia( '2041/09/delibera-10.pdf', hash( 'sha256', 'altro' ) ) );
	}

	/**
	 * A-375. Una tabella che c'e' ma non si legge ferma la lettura; una tabella che non c'e' si salta.
	 */
	public function test_a375_tabella_che_non_si_legge(): void {
		global $wpdb;

		$this->sorgente();
		$this->rapporto();

		$facoltativa = $wpdb->prefix . 'albopretorio_unitaorganizzative';
		$guasta      = $facoltativa;

		// Solo la domanda sulle colonne di quella tabella fallisce, con un errore che non e' "tabella inesistente".
		$guasto = static function ( string $istruzione ) use ( &$guasta ): string {
			return 'SHOW COLUMNS FROM `' . $guasta . '`' === $istruzione ? 'SHOW COLUMNS FROM `' . $guasta . '` WHERE' : $istruzione;
		};

		add_filter( 'query', $guasto );

		try {
			$letto = Importazione::leggi_sorgente( SorgenteSito::PERCORSO, null );

			$this->assertWPError( $letto, 'Una tabella facoltativa che non si legge non si salta come assente.' );
			$this->assertSame( 'albo_importazione_lettura', $letto->get_error_code() );
			$this->assertStringContainsString( $facoltativa, $letto->get_error_message() );
			$this->assertNull( Importazione::impronta_backup( SorgenteSito::PERCORSO ), 'Nessuna impronta da una lettura a meta\'.' );
			$this->assertWPError( $this->leggi_dalla_schermata(), 'Nessun rapporto.' );
			$this->assertTrue( SorgenteSito::presente(), 'La tabella degli atti si legge: la scelta resta.' );

			// La tabella degli atti che non si legge toglie la scelta.
			$guasta = $wpdb->prefix . 'albopretorio_atti';

			$this->assertFalse( SorgenteSito::presente() );
		} finally {
			remove_filter( 'query', $guasto );
		}

		// Controllo positivo: la tabella facoltativa davvero assente si salta, come nelle versioni vecchie.
		$wpdb->query( $wpdb->prepare( 'DROP TEMPORARY TABLE %i', $facoltativa ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- prova: la tabella deve sparire davvero.

		$letto = Importazione::leggi_sorgente( SorgenteSito::PERCORSO, null );

		$this->assertIsArray( $letto, is_wp_error( $letto ) ? $letto->get_error_message() : '' );
		$this->assertArrayNotHasKey( 'albopretorio_unitaorganizzative', $letto['tabelle'] );
		$this->assertArrayHasKey( 'albopretorio_resprocedura', $letto['tabelle'] );
	}

	/**
	 * A-376. La scelta nel modulo: c'e' solo con le tabelle; la preparazione della cartella va a blocchi.
	 */
	public function test_a376_scelta_e_preparazione_a_blocchi(): void {
		// Senza le tabelle di Albo Pretorio On line la voce non c'e' e la scelta si rifiuta.
		$this->assertFalse( SorgenteSito::presente() );
		$this->assertWPError( $this->leggi_dalla_schermata() );

		ob_start();
		SchermataImportazione::mostra();
		$senza = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'value="' . SorgenteSito::NOME . '"', $senza );

		$this->sorgente();

		ob_start();
		SchermataImportazione::mostra();
		$con = (string) ob_get_clean();

		$this->assertStringContainsString( 'value="' . SorgenteSito::NOME . '"', $con );

		// Un file per blocco: tre blocchi con la preparazione a meta', poi il rapporto.
		PreparazioneBackup::fissa_limiti( 1, null );

		$avanzamenti = array();

		for ( $giro = 0; $giro < 10; ++$giro ) {
			$esito = $this->leggi_dalla_schermata();

			$this->assertIsArray( $esito, is_wp_error( $esito ) ? $esito->get_error_message() : '' );

			if ( ! isset( $esito['preparazione'] ) ) {
				break;
			}

			$avanzamenti[] = $esito['preparazione']['voci_fatte'] . '/' . $esito['preparazione']['voci'];
		}

		$this->assertSame( array( '1/3', '2/3' ), $avanzamenti );
		$this->assertArrayHasKey( 'atti', $esito );
		$this->assertNull( Importazione::stato(), 'Leggere non avvia niente.' );
		$this->assertSame( array(), $this->importati() );

		$preparate = PreparazioneBackup::preparate( SorgenteSito::PERCORSO );

		$this->assertIsArray( $preparate );
		$this->assertSame( hash( 'sha256', self::FILE['allegato-secondo.pdf'] ), $preparate['file']['allegato-secondo.pdf']['impronta'] );

		// Un file nuovo nella cartella: le impronte salvate non valgono piu', e la lettura prepara di nuovo.
		file_put_contents( SorgenteSito::cartella() . '/nuovo.pdf', '%PDF-1.4 nuovo' );

		$this->assertNull( PreparazioneBackup::preparate( SorgenteSito::PERCORSO ) );
		$this->assertWPError( Importazione::rapporto( SorgenteSito::PERCORSO ) );

		$rifatta = $this->leggi_dalla_schermata();

		$this->assertSame( '1/4', $rifatta['preparazione']['voci_fatte'] . '/' . $rifatta['preparazione']['voci'] );
	}

	/**
	 * Importa tutto quello che il rapporto propone, blocco dopo blocco, fino alla fine.
	 *
	 * @param array<string, mixed> $rapporto Rapporto.
	 * @return array<string, mixed> Lo stato finale.
	 */
	private function importa_tutto( array $rapporto ): array {
		$impronta = Importazione::impronta_backup( SorgenteSito::PERCORSO );

		$this->assertIsString( $impronta );

		$stato = SchermataImportazione::importazione_da_invio( $this->invio_avvia( $rapporto, $impronta ) );

		$giri = 0;

		while ( is_array( $stato ) && 'in_corso' === $stato['stato'] && $giri < 20 ) {
			$stato = SchermataImportazione::importazione_da_invio(
				array(
					SchermataImportazione::CAMPO_GETTONE_IMPORTA => wp_create_nonce( SchermataImportazione::AZIONE_IMPORTA ),
					SchermataImportazione::CAMPO_OPERAZIONE      => 'continua',
				)
			);
			++$giri;
		}

		$this->assertIsArray( $stato, is_wp_error( $stato ) ? $stato->get_error_message() : '' );
		$this->assertSame( 'finita', $stato['stato'] );

		return $stato;
	}

	/**
	 * I file dei documenti del rapporto, con la loro impronta, per nome nella cartella.
	 *
	 * @param array<string, mixed> $rapporto Rapporto.
	 * @return array<string, string>
	 */
	private function file_del_rapporto( array $rapporto ): array {
		$file = array();

		foreach ( $rapporto['atti'] as $atto ) {
			foreach ( $atto['documenti'] as $documento ) {
				if ( null !== $documento['file'] ) {
					$file[ (string) $documento['file'] ] = (string) $documento['impronta'];
				}
			}
		}

		return $file;
	}

	/**
	 * Esegue una funzione con la cartella vista dal flusso che non apre i file con `illeggibile` nel percorso.
	 *
	 * @param callable $fai Funzione.
	 */
	private function con_file_illeggibili( callable $fai ): void {
		$vera = wp_upload_dir( null, false )['basedir'];

		CartellaConFileIlleggibile::registra( $vera );

		$finta = static function ( array $caricamenti ) use ( $vera ): array {
			$caricamenti['basedir'] = CartellaConFileIlleggibile::SCHEMA . '://' . $vera;

			return $caricamenti;
		};

		add_filter( 'upload_dir', $finta );

		try {
			$this->assertStringStartsWith( CartellaConFileIlleggibile::SCHEMA . '://', SorgenteSito::cartella(), 'Precondizione: la cartella si legge dal flusso.' );
			$fai();
		} finally {
			remove_filter( 'upload_dir', $finta );
			CartellaConFileIlleggibile::togli();
		}
	}

	/**
	 * A-383. Una barra rovescia nel nome di un file della cartella resta nel nome: il file si legge, si trova e si porta.
	 */
	public function test_a383_barra_rovescia_nel_nome(): void {
		global $wpdb;

		$this->sorgente();

		// Su Linux la barra rovescia e' un carattere come un altro: il nome qui sotto e' una cartella e un file, non tre.
		$nome      = "2041/09/piano d\\'assetto.pdf";
		$contenuto = '%PDF-1.4 piano di assetto';

		$this->assertNotFalse( file_put_contents( SorgenteSito::cartella() . '/' . $nome, $contenuto ) );
		$this->assertFileDoesNotExist( SorgenteSito::cartella() . "/2041/09/piano d/'assetto.pdf", 'Precondizione: il nome con la barra porterebbe a un file che non c\'e\'.' );

		$this->inserisci(
			$wpdb->prefix . 'albopretorio_atti',
			$this->atto_vecchio(
				array(
					'IdAtto'     => 6,
					'Numero'     => 16,
					'Oggetto'    => 'Piano di assetto',
					'DataInizio' => '2041-09-01',
					'DataFine'   => '2041-09-16',
				)
			)
		);
		$this->inserisci(
			$wpdb->prefix . 'albopretorio_allegati',
			$this->allegato_vecchio(
				array(
					'IdAllegato' => 6,
					'IdAtto'     => 6,
					'Allegato'   => '/var/www/vecchio/wp-content/uploads/AllegatiAttiAlboPretorio/' . $nome,
					'Impronta'   => hash( 'sha256', $contenuto ),
				)
			)
		);
		update_option( 'opt_AP_NumeroProgressivo', '17' );

		$this->assertArrayHasKey( $nome, (array) SorgenteSito::elenco(), 'Il nome resta quello scritto sul disco.' );

		$rapporto = $this->rapporto();

		$this->assertSame( hash( 'sha256', $contenuto ), $this->file_del_rapporto( $rapporto )[ $nome ] ?? null, 'Il file si legge e l\'allegato lo trova.' );
		$this->assertSame( array(), $rapporto['orfani'] );
		$this->assertNotContains( 'file_mancante', array_column( $rapporto['segnalazioni'], 'codice' ) );

		$stato = $this->importa_tutto( $rapporto );

		$this->assertSame( array(), $stato['non_riusciti'] );

		$importati = $this->importati();

		$this->assertArrayHasKey( '6', $importati );
		$this->assertSame( hash( 'sha256', $contenuto ), hash_file( 'sha256', (string) get_attached_file( (int) \AlboPretorioPa\DocumentiAtto::principale( $importati['6'] ) ) ), 'Il documento arriva byte per byte.' );
	}

	/**
	 * A-384. I file della cartella che non si leggono non fermano la lettura: il rapporto li nomina, gli altri si portano, e corretti i permessi si rileggono.
	 */
	public function test_a384_file_che_non_si_legge(): void {
		$this->sorgente();

		// Ventidue file che non si apriranno: il rapporto ne nomina venti e degli altri dice quanti sono.
		$nomi = array();

		for ( $numero = 1; $numero <= 22; ++$numero ) {
			$nomi[] = sprintf( '2041/09/illeggibile-%02d.pdf', $numero );
		}

		foreach ( $nomi as $nome ) {
			$this->assertNotFalse( file_put_contents( SorgenteSito::cartella() . '/' . $nome, '%PDF-1.4 non si apre' ) );
		}

		// Controllo a rovescio: letti dal disco come sono, i file si aprono e sono solo file che nessun allegato cita.
		$aperto = $this->rapporto();

		$this->assertSame( $nomi, $aperto['orfani'] );
		$this->assertNotContains( 'file_illeggibili', array_column( $aperto['segnalazioni'], 'codice' ) );

		PreparazioneBackup::cancella();

		// La stessa cartella vista da un flusso che quei file non li apre: sono i file con i permessi sbagliati.
		$this->con_file_illeggibili(
			function () use ( $nomi ): void {
				$this->assertArrayHasKey( $nomi[0], (array) SorgenteSito::elenco(), 'Precondizione: i file ci sono.' );

				$legame   = SorgenteSito::legame();
				$rapporto = $this->rapporto();
				$codici   = array_column( $rapporto['segnalazioni'], 'testo', 'codice' );

				$this->assertArrayHasKey( 'file_illeggibili', $codici, 'Il rapporto dice che i file non si leggono.' );
				$this->assertStringContainsString( '22 file della cartella non si leggono', $codici['file_illeggibili'] );
				$this->assertStringContainsString( $nomi[0], $codici['file_illeggibili'] );
				$this->assertStringContainsString( $nomi[19], $codici['file_illeggibili'] );
				$this->assertStringNotContainsString( $nomi[20], $codici['file_illeggibili'], 'Oltre i venti nomi si dice solo quanti sono.' );
				$this->assertStringEndsWith( ' e altri 2', $codici['file_illeggibili'] );
				$this->assertSame( array(), $rapporto['orfani'], 'Un file che non si legge non e\' un file che nessuno cita: e\' detto a parte.' );
				$this->assertArrayNotHasKey( $nomi[0], $this->file_del_rapporto( $rapporto ) );
				$this->assertSame( hash( 'sha256', self::FILE['2041/09/delibera-10.pdf'] ), $this->file_del_rapporto( $rapporto )['2041/09/delibera-10.pdf'] ?? null, 'Gli altri file si leggono.' );
				$this->assertSame( 2, count( Importazione::selezione( $rapporto, true )['atti'] ), 'Gli atti con i file buoni si portano.' );

				// Corretti i permessi sul server: nomi, dimensioni e date non cambiano, ma la rilettura i file li vede.
				CartellaConFileIlleggibile::$rifiuta = false;

				$this->assertSame( $legame, SorgenteSito::legame(), 'Precondizione: il legame della cartella non e\' cambiato.' );

				$riletto = $this->rapporto();

				$this->assertNotContains( 'file_illeggibili', array_column( $riletto['segnalazioni'], 'codice' ) );
				$this->assertSame( $nomi, $riletto['orfani'], 'I file ora si leggono, e sono quelli che nessun allegato cita.' );
			}
		);
	}

	/**
	 * A-385. Il file citato che non si legge non si sostituisce con un omonimo in un'altra cartella.
	 */
	public function test_a385_nessun_omonimo_al_posto_del_file_illeggibile(): void {
		global $wpdb;

		$this->sorgente();

		$citato  = '2041/illeggibile/delibera.pdf';
		$omonimo = '2040/01/delibera.pdf';

		foreach ( array(
			$citato  => '%PDF-1.4 la delibera citata',
			$omonimo => '%PDF-1.4 un altro procedimento',
		) as $nome => $contenuto ) {
			wp_mkdir_p( dirname( SorgenteSito::cartella() . '/' . $nome ) );
			$this->assertNotFalse( file_put_contents( SorgenteSito::cartella() . '/' . $nome, $contenuto ) );
		}

		$this->inserisci(
			$wpdb->prefix . 'albopretorio_atti',
			$this->atto_vecchio(
				array(
					'IdAtto'     => 6,
					'Numero'     => 16,
					'Oggetto'    => 'Delibera con un omonimo',
					'DataInizio' => '2041-09-01',
					'DataFine'   => '2041-09-16',
				)
			)
		);
		// Senza impronta registrata: solo il percorso dice quale file e'.
		$this->inserisci(
			$wpdb->prefix . 'albopretorio_allegati',
			$this->allegato_vecchio(
				array(
					'IdAllegato' => 6,
					'IdAtto'     => 6,
					'Allegato'   => '/var/www/vecchio/wp-content/uploads/AllegatiAttiAlboPretorio/' . $citato,
				)
			)
		);
		update_option( 'opt_AP_NumeroProgressivo', '17' );

		$documento = static function ( array $rapporto ): array {
			foreach ( $rapporto['atti'] as $atto ) {
				if ( '6' === (string) $atto['id'] ) {
					return $atto['documenti'][0];
				}
			}

			return array();
		};

		// Controllo a rovescio: letto dal disco, l'allegato trova il suo file e l'omonimo resta orfano.
		$aperto = $this->rapporto();

		$this->assertSame( $citato, $documento( $aperto )['file'] ?? null );
		$this->assertSame( array( $omonimo ), $aperto['orfani'] );

		PreparazioneBackup::cancella();

		$this->con_file_illeggibili(
			function () use ( $documento, $omonimo ): void {
				$rapporto = $this->rapporto();
				$voce     = $documento( $rapporto );
				$codici   = array_column( $rapporto['segnalazioni'], 'codice' );

				$this->assertArrayHasKey( 'file', $voce );
				$this->assertNull( $voce['file'], 'Il file citato non si legge: nessun file al suo posto.' );
				$this->assertSame( '', $voce['impronta'] );
				$this->assertSame( 'file che non si legge', $voce['verifica'] );
				$this->assertSame( array( $omonimo ), $rapporto['orfani'], 'L\'omonimo non e\' usato.' );
				$this->assertContains( 'file_illeggibili', $codici );

				$segnalazioni = array();

				foreach ( $rapporto['atti'] as $atto ) {
					if ( '6' === (string) $atto['id'] ) {
						$segnalazioni = array_column( $atto['segnalazioni'], 'testo', 'codice' );
					}
				}

				$this->assertArrayNotHasKey( 'file_altrove', $segnalazioni );
				$this->assertArrayHasKey( 'file_mancante', $segnalazioni );
				$this->assertStringContainsString( 'non si legge', $segnalazioni['file_mancante'] );
				$this->assertNotContains( '6', Importazione::selezione( $rapporto, true )['atti'], 'L\'atto senza il suo file non si porta.' );
			}
		);
	}
}
