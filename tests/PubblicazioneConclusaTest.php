<?php
/**
 * La pubblicazione conclusa alla scadenza: righe A-349..A-352, A-356 e A-357 (ALBO-03, ALBO-22).
 *
 * Gli atti si portano a pubblicato con il passaggio vero, e il compito alla
 * scadenza si esegue come lo esegue il cron di sistema, con il cron interno
 * di WordPress che non c'entra: si chiama la funzione del meccanismo comune.
 * La riapertura con la proroga e' in `ProrogaTest` (A-353), la consultazione
 * riservata in `ConsultazioneScadutiTest` (A-354), il pubblico prima e dopo il
 * compito in `ScadutiInvisibiliTest` (A-355).
 *
 * I valori attesi sono scritti per esteso: 1 ottobre 2041 alle 9:30 piu' 15
 * giorni fa fine il 16 ottobre; il compito gira il 17 alle 10:00.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa\Tests;

use AlboPretorioPa\ChiusuraPubblicazione;
use AlboPretorioPa\CopieStorico;
use AlboPretorioPa\Passaggi;
use AlboPretorioPa\Rifiuti;

use const AlboPretorioPa\SEZIONE;
use const AlboPretorioPa\TIPO;

/**
 * Pubblicazione conclusa: stato, passaggio alla scadenza, atto fermo, storico ed esportazione.
 */
class PubblicazioneConclusaTest extends \WP_UnitTestCase {

	use FlussoDiProva;

	/**
	 * L'istante in cui gira il compito: il giorno dopo la fine.
	 */
	private const ISTANTE_COMPITO = '2041-10-17 10:00:00';

	/**
	 * Il guasto attivo sulle istruzioni, o nullo.
	 *
	 * @var callable|null
	 */
	private $guasto = null;

	/**
	 * Gli archivi dell'esportazione, da cancellare.
	 *
	 * @var array<int, string>
	 */
	private array $archivi = array();

	/**
	 * Assetto comune, e l'aggancio che guasta le istruzioni.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->prepara_flusso();

		add_filter( 'query', array( $this, 'guasta' ) );
	}

	/**
	 * Ripulisce.
	 */
	public function tear_down(): void {
		global $wpdb;

		remove_filter( 'query', array( $this, 'guasta' ) );

		$this->guasto = null;
		$wpdb->suppress_errors( false );

		foreach ( $this->archivi as $percorso ) {
			if ( file_exists( $percorso ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- prova: l'archivio temporaneo dell'esportazione.
				unlink( $percorso );
			}
		}

		delete_option( \Conformita_Core_Compito_Scadenza::BATTITO );
		delete_option( \Conformita_Core_Compito_Scadenza::SEGNAPOSTO );

		$this->smonta_flusso();

		parent::tear_down();
	}

	/**
	 * Sostituisce con un'istruzione che fallisce quelle che il guasto attivo riconosce.
	 *
	 * @param string $istruzione Istruzione.
	 * @return string
	 */
	public function guasta( $istruzione ) {
		if ( null !== $this->guasto && ( $this->guasto )( (string) $istruzione ) ) {
			return 'SELECT guasto_forzato FROM tabella_che_non_esiste';
		}

		return $istruzione;
	}

	/**
	 * Attiva un guasto sulle istruzioni che contengono tutti i pezzi indicati.
	 *
	 * @param array<int, string> $pezzi Pezzi dell'istruzione.
	 */
	private function guasta_istruzioni( array $pezzi ): void {
		global $wpdb;

		$wpdb->suppress_errors( true );

		$this->guasto = static function ( string $istruzione ) use ( $pezzi ): bool {
			foreach ( $pezzi as $pezzo ) {
				if ( false === strpos( $istruzione, $pezzo ) ) {
					return false;
				}
			}

			return true;
		};
	}

	/**
	 * Toglie il guasto.
	 */
	private function ripara(): void {
		global $wpdb;

		$this->guasto = null;
		$wpdb->suppress_errors( false );
	}

	/**
	 * Un atto pubblicato con il passaggio vero all'istante indicato.
	 *
	 * @param string $istante Data e ora nel fuso del sito.
	 * @param string $oggetto Oggetto.
	 * @return int
	 */
	private function pubblicato_il( string $istante = '2041-10-01 09:30:00', string $oggetto = 'Atto di prova' ): int {
		$this->fissa_orologi( $istante );

		$id    = $this->atto_in_verifica( 'normativo', array( 'post_title' => $oggetto ) );
		$esito = $this->pubblica_da_codice( $id, $this->pubblicatore );

		$this->assertIsArray( $esito, is_wp_error( $esito ) ? $esito->get_error_message() : '' );

		return $id;
	}

	/**
	 * Esegue il compito alla scadenza come il cron di sistema, senza utente.
	 *
	 * @return mixed
	 */
	private function compito() {
		return $this->come(
			0,
			static function () {
				return conformita_core_esegui_compito_scadenza();
			}
		);
	}

	/**
	 * Le voci automatiche della rimozione dell'atto.
	 *
	 * @param int $atto_id Atto.
	 * @return int
	 */
	private function rimozioni( int $atto_id ): int {
		return count( $this->voci_di( $atto_id, array( 'azione' => 'rimozione' ) ) );
	}

	/**
	 * A-349: lo stato "Pubblicazione conclusa", dichiarato al meccanismo comune, e l'azione sul compito.
	 */
	public function test_a349_stato_e_dichiarazioni(): void {
		$stato = get_post_status_object( ChiusuraPubblicazione::CONCLUSO );

		$this->assertInstanceOf( \stdClass::class, $stato );
		$this->assertSame( 'Pubblicazione conclusa', $stato->label );
		$this->assertFalse( $stato->public, 'Non pubblico: WordPress non lo mostra a nessuno.' );
		$this->assertTrue( $stato->protected, 'Protetto: la schermata dell\'atto si apre a chi lo gestisce.' );
		$this->assertFalse( $stato->private );
		$this->assertTrue( $stato->show_in_admin_status_list, 'Contato fra gli stati dell\'elenco degli atti.' );
		$this->assertContains( ChiusuraPubblicazione::CONCLUSO, ChiusuraPubblicazione::STATI_FERMI );

		$this->assertTrue( \Conformita_Core_Tipi::stato_concluso( TIPO, ChiusuraPubblicazione::CONCLUSO ), 'Dichiarato concluso al meccanismo comune.' );
		$this->assertFalse( \Conformita_Core_Tipi::stato_concluso( TIPO, ChiusuraPubblicazione::DEFISSO ), 'Il tolto dall\'albo prima della scadenza no.' );
		$this->assertFalse( \Conformita_Core_Tipi::stato_concluso( TIPO, ChiusuraPubblicazione::ANNULLATO ), 'L\'annullato no.' );

		$doppia = conformita_core_registra_azione_alla_scadenza( SEZIONE, array( 'publish' ), '__return_true' );
		$this->assertWPError( $doppia, 'L\'azione della sezione e\' gia\' registrata.' );
		$this->assertSame( 'conformita_core_compito_duplicato', $doppia->get_error_code() );

		$this->assertTrue( \AlboPretorioPa\TipoAtto::registra(), 'Una seconda registrazione nella stessa richiesta riesce.' );
	}

	/**
	 * A-350: il compito porta a concluso l'atto scaduto, e solo quello (ALBO-03).
	 */
	public function test_a350_il_compito_conclude_gli_scaduti(): void {
		$scaduto   = $this->pubblicato_il( '2041-10-01 09:30:00', 'Scaduto' );
		$oggi      = $this->pubblicato_il( '2041-10-02 09:30:00', 'Scade oggi' );
		$futuro    = $this->pubblicato_il( '2041-10-10 09:30:00', 'Futuro' );
		$annullato = $this->pubblicato_il( '2041-10-01 10:00:00', 'Annullato' );
		$defisso   = $this->pubblicato_il( '2041-10-01 10:30:00', 'Defisso' );
		$verifica  = $this->atto_in_verifica( 'normativo', array( 'post_title' => 'In verifica' ) );

		$this->fissa_orologi( '2041-10-05 10:00:00' );
		$this->assertIsInt( $this->come( $this->pubblicatore, static fn () => albo_pretorio_annulla( $annullato, 'Annullato in autotutela.' ) ) );
		$this->assertIsInt( $this->come( $this->pubblicatore, static fn () => albo_pretorio_defiggi( $defisso, 'dati_inesatti', 'Dati sbagliati.' ) ) );

		$this->assertSame( '2041-10-16', conformita_core_fine_pubblicazione( $scaduto ), 'Precondizione.' );
		$this->assertSame( '2041-10-17', conformita_core_fine_pubblicazione( $oggi ), 'Precondizione.' );

		// Il giorno della fine l'atto e' ancora in pubblicazione: il compito non lo tocca.
		$this->fissa_orologi( '2041-10-16 23:00:00' );
		$this->assertSame(
			array(
				'contenuti' => 0,
				'falliti'   => 0,
				'completo'  => true,
			),
			$this->compito()
		);
		$this->assertSame( 'publish', get_post_status( $scaduto ), 'L\'ultimo giorno resta pubblicato.' );

		$altri = array(
			$oggi      => 'publish',
			$futuro    => 'publish',
			$annullato => ChiusuraPubblicazione::ANNULLATO,
			$defisso   => ChiusuraPubblicazione::DEFISSO,
			$verifica  => ChiusuraPubblicazione::IN_VERIFICA,
		);
		$prime = array();

		foreach ( array_keys( $altri ) as $id ) {
			$prime[ $id ] = $this->fotografia( $id );
		}

		$rimozioni = $this->rimozioni( $scaduto );

		$this->fissa_orologi( self::ISTANTE_COMPITO );

		// Come lo chiama wp-cron.php: l'aggancio del compito.
		$this->come(
			0,
			static function () {
				do_action( \Conformita_Core_Compito_Scadenza::COMPITO );
			}
		);

		clean_post_cache( $scaduto );
		$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $scaduto ), 'Lo scaduto e\' concluso.' );
		$this->assertSame( '2041-10-16', conformita_core_fine_pubblicazione( $scaduto ), 'La fine resta quella.' );
		$this->assertSame( $rimozioni + 1, $this->rimozioni( $scaduto ), 'Il registro del meccanismo comune ha la voce della rimozione.' );

		$voci = $this->voci_di( $scaduto, array( 'azione' => 'rimozione' ) );
		$voce = end( $voci );
		$this->assertSame( 0, (int) $voce['utente'], 'Scritta dal sistema, senza utente.' );

		$battito = conformita_core_battito_compito_scadenza();
		$this->assertIsArray( $battito );
		$this->assertSame( 1, $battito['contenuti'] );
		$this->assertSame( 0, $battito['falliti'] );

		foreach ( $altri as $id => $stato ) {
			clean_post_cache( $id );
			$this->assertSame( $stato, get_post_status( $id ), get_the_title( $id ) . ': non toccato.' );
			$this->assertSame( $prime[ $id ], $this->fotografia( $id ), get_the_title( $id ) . ': fotografia invariata.' );
		}

		// La seconda esecuzione non trova niente.
		$this->assertSame(
			array(
				'contenuti' => 0,
				'falliti'   => 0,
				'completo'  => true,
			),
			$this->compito()
		);
		$this->assertSame( $rimozioni + 1, $this->rimozioni( $scaduto ), 'Nessuna voce in piu\'.' );
	}

	/**
	 * A-351: i rifiuti del passaggio alla scadenza, e il tutto o niente.
	 */
	public function test_a351_rifiuti_e_tutto_o_niente(): void {
		global $wpdb;

		$id       = $this->pubblicato_il();
		$bozza    = $this->atto_completo( 'normativo', array( 'post_title' => 'Bozza' ) );
		$articolo = self::factory()->post->create();

		$this->fissa_orologi( '2041-10-16 23:59:59' );

		$rifiuti = array(
			'il giorno della fine' => array( $id, 'albo_atto_non_scaduto' ),
			'una bozza'            => array( $bozza, 'albo_atto_non_pubblicato' ),
			'un articolo'          => array( $articolo, 'albo_non_un_atto' ),
			'nessun contenuto'     => array( 0, 'albo_non_un_atto' ),
			'un testo'             => array( 'non un numero', 'albo_non_un_atto' ),
		);

		$prima = $this->fotografia( $id );

		foreach ( $rifiuti as $caso => list( $atto, $codice ) ) {
			$esito = Passaggi::concludi_alla_scadenza( $atto );

			$this->assertWPError( $esito, $caso );
			$this->assertSame( $codice, $esito->get_error_code(), $caso );
		}

		$this->assertSame( $prima, $this->fotografia( $id ), 'Niente e\' cambiato.' );

		// Una data di fine che non si legge: il compito la salta, il passaggio la rifiuta.
		$rotto = $this->pubblicato_il( '2041-10-01 11:00:00', 'Data rotta' );
		$this->scavalca_barriera(
			static function () use ( $rotto ) {
				global $wpdb;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- prova: la data rovinata come la lascerebbe un altro programma.
				return $wpdb->update(
					$wpdb->postmeta,
					array( 'meta_value' => '2041-02-30' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- prova: una riga scritta a mano, non una ricerca.
					array(
						'post_id'  => $rotto,
						'meta_key' => conformita_core_chiave_fine_pubblicazione(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- prova: una riga scritta a mano, non una ricerca.
					)
				);
			}
		);
		wp_cache_flush();

		$this->fissa_orologi( self::ISTANTE_COMPITO );

		$esito = Passaggi::concludi_alla_scadenza( $rotto );
		$this->assertWPError( $esito );
		$this->assertSame( 'albo_fine_non_leggibile', $esito->get_error_code() );
		$this->assertSame( 'publish', get_post_status( $rotto ) );

		// Tutto o niente: la voce automatica della rimozione non si scrive.
		$registro = $wpdb->prefix . 'conformita_core_registro';
		$guasti   = array(
			'scrittura dello stato'           => array( 'albo_stato_non_scritto', array( 'UPDATE `' . $wpdb->posts . '`', "'" . ChiusuraPubblicazione::CONCLUSO . "'" ) ),
			'voce automatica della rimozione' => array( 'albo_voce_automatica_mancante', array( 'INSERT INTO `' . $registro . '`', "'rimozione'" ) ),
		);

		foreach ( $guasti as $caso => list( $codice, $pezzi ) ) {
			$prima     = $this->fotografia( $id );
			$rimozioni = $this->rimozioni( $id );

			$this->guasta_istruzioni( $pezzi );

			try {
				$esito = $this->compito();
			} finally {
				$this->ripara();
			}

			$this->assertSame( 1, $esito['falliti'] ?? null, $caso . ': il compito lo conta fra i falliti.' );
			$this->assertSame( 0, $esito['contenuti'] ?? null, $caso );
			clean_post_cache( $id );
			$this->assertSame( 'publish', get_post_status( $id ), $caso . ': resta pubblicato.' );
			$this->assertSame( $prima, $this->fotografia( $id ), $caso . ': fotografia invariata.' );
			$this->assertSame( $rimozioni, $this->rimozioni( $id ), $caso . ': nessuna voce.' );

			$diretto = $this->guasta_e_concludi( $pezzi, $id );
			$this->assertWPError( $diretto, $caso );
			$this->assertContains( $codice, $diretto->get_error_codes(), $caso . ': con il codice del pezzo fallito.' );
		}

		// Controllo positivo: riparato, il compito lo conclude.
		$esito = $this->compito();
		$this->assertSame( 1, $esito['contenuti'] ?? null );
		clean_post_cache( $id );
		$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $id ) );
	}

	/**
	 * Il passaggio alla scadenza chiamato direttamente con un guasto attivo.
	 *
	 * @param array<int, string> $pezzi   Pezzi dell'istruzione da guastare.
	 * @param int                $atto_id Atto.
	 * @return mixed
	 */
	private function guasta_e_concludi( array $pezzi, int $atto_id ) {
		$this->guasta_istruzioni( $pezzi );

		try {
			return Passaggi::concludi_alla_scadenza( $atto_id );
		} finally {
			$this->ripara();
		}
	}

	/**
	 * A-352: l'atto concluso e' fermo; si annulla, e non si toglie dall'albo.
	 */
	public function test_a352_concluso_fermo_e_annullabile(): void {
		$id = $this->pubblicato_il();

		$this->fissa_orologi( self::ISTANTE_COMPITO );
		$this->assertSame( 1, $this->compito()['contenuti'] ?? null );
		clean_post_cache( $id );
		$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $id ), 'Precondizione.' );

		$prima = $this->fotografia( $id );

		// Da codice il rifiuto arriva a chi programma come segnalazione.
		$this->setExpectedIncorrectUsage( 'wp_insert_post' );

		foreach ( array( $this->amministratore, $this->pubblicatore ) as $utente ) {
			foreach ( array(
				'torna pubblicato' => array( 'post_status' => 'publish' ),
				'torna in bozza'   => array( 'post_status' => 'draft' ),
				'cambia oggetto'   => array( 'post_title' => 'Oggetto cambiato' ),
			) as $caso => $campi ) {
				$this->come(
					$utente,
					static function () use ( $id, $campi ) {
						return wp_update_post( array( 'ID' => $id ) + $campi, true );
					}
				);
				clean_post_cache( $id );
				$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $id ), $caso . ': resta concluso.' );
				$this->assertSame( $prima, $this->fotografia( $id ), $caso . ': fotografia invariata.' );
			}

			$this->come(
				$utente,
				static function () use ( $id ) {
					return wp_trash_post( $id );
				}
			);
			clean_post_cache( $id );
			$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $id ), 'Non va nel cestino.' );
		}

		// Dalla schermata di WordPress: il rifiuto dice che la pubblicazione e' conclusa.
		wp_set_current_user( $this->pubblicatore );
		set_current_screen( 'post' );

		$_POST = array(
			'action'               => 'editpost',
			'post_ID'              => (string) $id,
			'post_type'            => TIPO,
			'post_title'           => 'Oggetto dalla schermata',
			'original_post_status' => ChiusuraPubblicazione::CONCLUSO,
			'post_status'          => 'publish',
			'_wpnonce'             => wp_create_nonce( 'update-post_' . $id ),
		);

		try {
			edit_post();
		} catch ( \WPDieException $fermato ) {
			unset( $fermato );
		} finally {
			$_POST = array();
		}

		$this->assertArrayHasKey( 'albo_atto_concluso', Rifiuti::preleva_per_utente( $id ), 'Il rifiuto della schermata dice che la pubblicazione e\' conclusa.' );
		$this->assertSame( $prima, $this->fotografia( $id ), 'Dalla schermata: fotografia invariata.' );

		// I documenti dell'atto concluso sono fermi come quelli del pubblicato (ALBO-09).
		$this->setExpectedIncorrectUsage( \AlboPretorioPa\DocumentiFermi::SEGNALAZIONE );
		$documento = (int) \AlboPretorioPa\DocumentiAtto::principale( $id );
		$file      = get_post_meta( $documento, '_wp_attached_file', true );
		$this->assertNotSame( '', $file, 'Precondizione: il documento ha il suo file.' );
		$this->assertFalse( wp_delete_attachment( $documento, true ), 'Il documento del concluso non si cancella.' );
		$this->assertFalse( delete_post_meta_by_key( '_wp_attached_file' ), 'La chiave del file non si toglie a tutti i contenuti.' );
		$this->assertSame( $file, get_post_meta( $documento, '_wp_attached_file', true ), 'Il file resta legato al documento.' );

		// Il riquadro si aggancia alla schermata dell'atto concluso.
		global $wp_meta_boxes;
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- prova: i riquadri della schermata, da capo.
		$this->come( $this->pubblicatore, static fn () => \AlboPretorioPa\RiquadroPassaggi::riquadro( get_post( $id ) ) );
		$this->assertNotEmpty( $wp_meta_boxes[ TIPO ]['normal']['default'][ \AlboPretorioPa\RiquadroPassaggi::RIQUADRO ] ?? null, 'Il riquadro dei passaggi c\'e\' sulla schermata del concluso.' );
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- prova: si ripulisce.

		// Il riquadro dei passaggi dice che la pubblicazione e' conclusa e offre l'annullamento, non la defissione.
		$riquadro = $this->come(
			$this->pubblicatore,
			static function () use ( $id ) {
				ob_start();
				\AlboPretorioPa\RiquadroPassaggi::mostra( get_post( $id ) );

				return (string) ob_get_clean();
			}
		);
		$this->assertStringContainsString( '<strong>Pubblicazione conclusa</strong>', $riquadro, 'Il riquadro dice che la pubblicazione e\' conclusa.' );
		$this->assertStringContainsString( 'name="' . \AlboPretorioPa\RiquadroPassaggi::CAMPO_MOTIVO_ANNULLAMENTO . '"', $riquadro, 'Il riquadro offre l\'annullamento.' );
		$this->assertStringNotContainsString( 'Tolto dall&#039;albo', $riquadro, 'Non lo dice tolto dall\'albo.' );

		$defissione = $this->come( $this->pubblicatore, static fn () => albo_pretorio_defiggi( $id, 'dati_inesatti', 'Dati sbagliati.' ) );
		$this->assertWPError( $defissione );
		$this->assertSame( 'albo_atto_gia_scaduto', $defissione->get_error_code(), 'Non c\'e\' niente da anticipare.' );
		$this->assertSame( $prima, $this->fotografia( $id ) );

		$senza = $this->come( $this->pubblicatore, static fn () => albo_pretorio_annulla( $id, '' ) );
		$this->assertWPError( $senza );
		$this->assertStringContainsString( 'resta com\'era', $senza->get_error_message() );

		// Controllo positivo: si annulla, con il motivo.
		$annullamento = $this->come( $this->pubblicatore, static fn () => albo_pretorio_annulla( $id, 'Annullato in autotutela.' ) );
		$this->assertIsInt( $annullamento, is_wp_error( $annullamento ) ? $annullamento->get_error_message() : '' );
		clean_post_cache( $id );
		$this->assertSame( ChiusuraPubblicazione::ANNULLATO, get_post_status( $id ) );
	}

	/**
	 * A-356: il compito dopo una defissione anticipata non tocca niente (ALBO-22).
	 */
	public function test_a356_compito_dopo_la_defissione_anticipata(): void {
		$primo   = $this->pubblicato_il( '2041-10-01 09:30:00', 'Primo' );
		$secondo = $this->pubblicato_il( '2041-10-01 10:00:00', 'Secondo' );

		$this->fissa_orologi( '2041-10-05 10:00:00' );
		$this->assertIsInt( $this->come( $this->pubblicatore, static fn () => albo_pretorio_defiggi( $primo, 'dati_inesatti', 'Dati sbagliati.', 'vale_periodo_trascorso' ) ) );
		$this->assertIsInt( $this->come( $this->pubblicatore, static fn () => albo_pretorio_defiggi( $secondo, 'dati_inesatti', 'Dati sbagliati.' ) ) );

		$fotografie = array(
			$primo   => $this->fotografia( $primo ),
			$secondo => $this->fotografia( $secondo ),
		);
		$voci       = array(
			$primo   => $this->voci_di( $primo ),
			$secondo => $this->voci_di( $secondo ),
		);

		// Oltre la fine pianificata di tutti e due, il 16.
		$this->fissa_orologi( '2041-10-20 10:00:00' );

		foreach ( array( 1, 2 ) as $giro ) {
			$this->assertSame( 0, $this->compito()['contenuti'] ?? null, 'Esecuzione ' . $giro . ': niente da fare.' );

			foreach ( $fotografie as $id => $fotografia ) {
				clean_post_cache( $id );
				$this->assertSame( ChiusuraPubblicazione::DEFISSO, get_post_status( $id ), 'Esecuzione ' . $giro . ': resta tolto dall\'albo.' );
				$this->assertSame( $fotografia, $this->fotografia( $id ), 'Esecuzione ' . $giro . ': fotografia invariata.' );
				$this->assertSame( $voci[ $id ], $this->voci_di( $id ), 'Esecuzione ' . $giro . ': nessuna voce nuova.' );
			}
		}

		$this->assertNull( Passaggi::effetto( $secondo ), 'Sul secondo nessun effetto dichiarato da nessuno.' );

		// Controllo positivo: la dichiarazione tardiva sul secondo riesce.
		$dichiarata = $this->come( $this->pubblicatore, static fn () => albo_pretorio_dichiara_effetto( $secondo, 'va_rifatta' ) );
		$this->assertIsInt( $dichiarata, is_wp_error( $dichiarata ) ? $dichiarata->get_error_message() : '' );
	}

	/**
	 * A-357: lo storico pubblico accetta la copia del concluso, l'esportazione ne dice lo stato.
	 */
	public function test_a357_storico_ed_esportazione(): void {
		$id      = $this->pubblicato_il();
		$defisso = $this->pubblicato_il( '2041-10-01 10:00:00', 'Defisso' );

		$this->fissa_orologi( '2041-10-05 10:00:00' );
		$this->assertIsInt( $this->come( $this->pubblicatore, static fn () => albo_pretorio_defiggi( $defisso, 'dati_inesatti', 'Dati sbagliati.' ) ) );

		$this->fissa_orologi( self::ISTANTE_COMPITO );
		$this->assertTrue( CopieStorico::ammissibile( $id ), 'Precondizione: lo scaduto ancora pubblicato entra nello storico.' );

		$this->assertSame( 1, $this->compito()['contenuti'] ?? null );
		clean_post_cache( $id );
		$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $id ), 'Precondizione.' );

		$this->assertTrue( CopieStorico::ammissibile( $id ), 'Il concluso entra nello storico.' );

		$rifiuto = CopieStorico::ammissibile( $defisso );
		$this->assertWPError( $rifiuto, 'Il tolto prima della scadenza no.' );
		$this->assertSame( 'albo_copia_non_regolare', $rifiuto->get_error_code() );

		$esito = $this->come( $this->amministratore, static fn () => albo_pretorio_esporta_anno( 2041 ) );
		$this->assertIsArray( $esito, is_wp_error( $esito ) ? $esito->get_error_message() : '' );
		$this->archivi[] = $esito['percorso'];

		$archivio = new \ZipArchive();
		$this->assertTrue( $archivio->open( $esito['percorso'], \ZipArchive::RDONLY ) );
		$dati = json_decode( (string) $archivio->getFromName( 'atti.json' ), true );
		$archivio->close();

		$stati = array();

		foreach ( (array) ( $dati['atti'] ?? array() ) as $atto ) {
			$stati[ (string) $atto['oggetto'] ] = $atto['stato'];
		}

		$this->assertSame( 'concluso', $stati['Atto di prova'] ?? null );
		$this->assertSame( 'defisso', $stati['Defisso'] ?? null );
	}
}
