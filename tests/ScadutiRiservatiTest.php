<?php
/**
 * Gli atti scaduti in amministrazione: righe A-290..A-292 e A-371 (ALBO-34).
 *
 * Un atto la cui pubblicazione e' finita si consulta con il permesso apposito,
 * e chi redige soltanto non lo ha. In amministrazione l'atto scaduto non si
 * apre, non si legge, non si cancella e non compare nell'elenco degli atti
 * per chi non ha ne' la consultazione ne' la pubblicazione; i suoi documenti
 * seguono l'atto. Chi pubblica conserva i passaggi sugli scaduti.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa\Tests;

use AlboPretorioPa\ChiusuraPubblicazione;
use AlboPretorioPa\DocumentiAtto;
use AlboPretorioPa\Permessi;

use const AlboPretorioPa\RUOLO_REDATTORE;
use const AlboPretorioPa\TIPO;

/**
 * Lo scaduto resta riservato anche in amministrazione.
 */
class ScadutiRiservatiTest extends \WP_UnitTestCase {

	use FlussoDiProva;

	/**
	 * Le consegne emesse dal meccanismo comune.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $consegne = array();

	/**
	 * Assetto comune.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->prepara_flusso();

		\Conformita_Core_Consegna::fissa_emettitore(
			function ( array $risposta ): void {
				$this->consegne[] = $risposta;
			}
		);
	}

	/**
	 * Ripulisce.
	 */
	public function tear_down(): void {
		\Conformita_Core_Consegna::fissa_emettitore( null );
		$_GET     = array();
		$_REQUEST = array();

		$this->smonta_flusso();

		parent::tear_down();
	}

	/**
	 * Un atto del tipo normativo, 15 giorni, pubblicato nell'istante indicato.
	 *
	 * @param string $istante Data e ora nel fuso del sito.
	 * @param string $oggetto Oggetto.
	 * @return int
	 */
	private function pubblicato_il( string $istante, string $oggetto ): int {
		$this->fissa_orologi( $istante );

		$id = $this->atto_in_verifica( 'normativo', array( 'post_title' => $oggetto ) );

		$esito = $this->pubblica_da_codice( $id, $this->pubblicatore );

		$this->assertIsArray( $esito, is_wp_error( $esito ) ? $esito->get_error_message() : '' );

		return $id;
	}

	/**
	 * Gli identificativi dell'elenco degli atti in amministrazione, come l'utente indicato.
	 *
	 * @param int $utente Utente.
	 * @return array<int, int>
	 */
	private function elenco( int $utente ): array {
		return $this->come(
			$utente,
			static function () {
				set_current_screen( 'edit-' . TIPO );

				try {
					wp_edit_posts_query(
						array(
							'post_type' => TIPO,
						)
					);

					$trovati = array_map( 'intval', wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );
				} finally {
					set_current_screen( 'front' );
				}

				sort( $trovati );

				return $trovati;
			}
		);
	}

	/**
	 * Il permesso indicato sul contenuto, come l'utente indicato.
	 *
	 * @param int    $utente   Utente.
	 * @param string $permesso Permesso.
	 * @param int    $id       Contenuto.
	 * @return bool
	 */
	private function puo( int $utente, string $permesso, int $id ): bool {
		clean_post_cache( $id );

		return user_can( $utente, $permesso, $id );
	}

	/**
	 * A-290: l'atto scaduto e i suoi documenti non si aprono per chi redige soltanto.
	 */
	public function test_a290_lo_scaduto_non_si_apre_a_chi_redige(): void {
		$scaduto = $this->pubblicato_il( '2041-09-01 09:30:00', 'Atto scaduto' );
		$attuale = $this->pubblicato_il( '2041-10-01 09:30:00', 'Atto in corso' );
		$bozza   = $this->atto_completo();

		$this->fissa_orologi( '2041-10-10 10:00:00' );

		$this->assertTrue( conformita_core_scaduto( $scaduto ), 'Precondizione: il primo e\' scaduto.' );
		$this->assertFalse( conformita_core_scaduto( $attuale ), 'Precondizione: il secondo e\' in corso.' );

		$documento = DocumentiAtto::principale( $scaduto );

		$this->assertIsInt( $documento, 'Precondizione: lo scaduto ha il suo documento.' );

		$redattore          = self::factory()->user->create( array( 'role' => RUOLO_REDATTORE ) );
		$solo_pubblicazione = $this->utente_con( Permessi::CHIAVI_PUBBLICAZIONE );
		$solo_consultazione = $this->utente_con( array( Permessi::CHIAVE_CONSULTAZIONE ) );

		foreach ( array(
			'ruolo del redattore'           => $redattore,
			'insieme di chi redige, a mano' => $this->redattore,
		) as $chi => $utente ) {
			foreach ( array( 'edit_post', 'read_post', 'delete_post' ) as $permesso ) {
				$this->assertFalse( $this->puo( $utente, $permesso, $scaduto ), $chi . ': ' . $permesso . ' sullo scaduto.' );
			}

			$this->assertFalse( $this->puo( $utente, 'read_post', $documento ), $chi . ': il documento dello scaduto segue l\'atto.' );
			$this->assertFalse( $this->puo( $utente, 'edit_post', $documento ), $chi . ': anche in modifica.' );
		}

		$this->assertTrue( $this->puo( $this->redattore, 'edit_post', $attuale ), 'Controllo positivo: l\'atto in corso del suo autore si apre.' );
		$this->assertTrue( $this->puo( $this->redattore, 'edit_post', $bozza ), 'E la sua bozza.' );
		$this->assertTrue( $this->puo( $redattore, 'read_post', $attuale ), 'Il redattore legge l\'atto in corso.' );

		foreach ( array(
			'chi pubblica, con il ruolo dell\'albo' => $this->pubblicatore,
			'chi pubblica senza la consultazione'   => $solo_pubblicazione,
			'amministratore'                        => $this->amministratore,
		) as $chi => $utente ) {
			$this->assertTrue( $this->puo( $utente, 'edit_post', $scaduto ), $chi . ': i passaggi sugli scaduti restano suoi.' );
			$this->assertTrue( $this->puo( $utente, 'read_post', $documento ), $chi . ': il documento si legge.' );
		}

		$this->assertTrue( $this->puo( $solo_consultazione, 'read_post', $scaduto ), 'Chi consulta soltanto legge lo scaduto.' );
		$this->assertFalse( $this->puo( $solo_consultazione, 'edit_post', $scaduto ), 'E non lo modifica.' );
	}

	/**
	 * A-291: l'elenco degli atti non mostra gli scaduti a chi redige soltanto.
	 *
	 * Ci sono anche tre atti con la data di fine guasta, scritta a parole, in
	 * un giorno che non esiste o due volte, che valgono come scaduti, e la
	 * bozza, che una data di fine non l'ha e resta.
	 */
	public function test_a291_l_elenco_non_mostra_gli_scaduti_a_chi_redige(): void {
		$scaduto     = $this->pubblicato_il( '2041-09-01 09:30:00', 'Atto scaduto' );
		$rotto       = $this->pubblicato_il( '2041-10-01 09:20:00', 'Atto con la fine scritta a parole' );
		$impossibile = $this->pubblicato_il( '2041-10-01 09:21:00', 'Atto con una fine che non esiste' );
		$doppio      = $this->pubblicato_il( '2041-10-01 09:22:00', 'Atto con due fini' );
		$attuale     = $this->pubblicato_il( '2041-10-01 09:30:00', 'Atto in corso' );
		$ultimo      = $this->pubblicato_il( '2041-09-25 09:30:00', 'Atto all\'ultimo giorno' );
		$bozza       = $this->atto_completo();

		$this->scavalca_barriera(
			static function () use ( $rotto, $impossibile, $doppio ) {
				update_post_meta( $rotto, conformita_core_chiave_fine_pubblicazione(), 'domani' );
				update_post_meta( $impossibile, conformita_core_chiave_fine_pubblicazione(), '2042-02-31' );
				add_post_meta( $doppio, conformita_core_chiave_fine_pubblicazione(), '2042-12-31' );
			}
		);

		foreach ( array( $rotto, $impossibile, $doppio ) as $guasto ) {
			$this->assertTrue( conformita_core_scaduto( $guasto ), 'Precondizione: la fine guasta vale come scaduta.' );
		}

		$this->fissa_orologi( '2041-10-10 10:00:00' );

		$this->assertSame( '2041-10-10', get_post_meta( $ultimo, conformita_core_chiave_fine_pubblicazione(), true ), 'Precondizione: oggi e\' l\'ultimo giorno del quarto.' );

		$redattore = self::factory()->user->create( array( 'role' => RUOLO_REDATTORE ) );
		$tutti     = array( $scaduto, $rotto, $impossibile, $doppio, $attuale, $ultimo, $bozza );

		sort( $tutti );

		$visibili = array( $attuale, $ultimo, $bozza );

		sort( $visibili );

		$this->assertSame( $visibili, $this->elenco( $this->redattore ), 'Chi redige soltanto: niente scaduti, niente fine guasta.' );
		$this->assertSame( $visibili, $this->elenco( $redattore ), 'Il ruolo del redattore, lo stesso.' );
		$this->assertSame( $tutti, $this->elenco( $this->pubblicatore ), 'Chi pubblica vede tutto.' );
		$this->assertSame( $tutti, $this->elenco( $this->amministratore ), 'L\'amministratore vede tutto.' );

		$articolo = self::factory()->post->create( array( 'post_date' => '2041-01-01 10:00:00' ) );

		$articoli = $this->come(
			$redattore,
			static function () {
				return new \WP_Query(
					array(
						'post_type'   => 'post',
						'post_status' => 'any',
						'fields'      => 'ids',
					)
				);
			}
		);

		$this->assertContains( $articolo, array_map( 'intval', $articoli->posts ), 'Le altre interrogazioni non cambiano.' );
	}

	/**
	 * Chiede un documento alla consegna amministrativa, con il collegamento costruito per l'utente.
	 *
	 * @param int $utente    Utente.
	 * @param int $documento Documento.
	 * @return int Stato della risposta.
	 */
	private function consegna_come( int $utente, int $documento ): int {
		return $this->come(
			$utente,
			function () use ( $documento ) {
				$indirizzo = html_entity_decode( (string) conformita_core_indirizzo_consegna_amministrativa( $documento ) );
				wp_parse_str( (string) wp_parse_url( $indirizzo, PHP_URL_QUERY ), $parametri );
				$this->assertNotEmpty( $parametri['action'] ?? '', 'Precondizione: il collegamento della consegna amministrativa.' );

				$this->consegne = array();
				$_GET           = $parametri;
				$_REQUEST       = $parametri;
				do_action( 'admin_post_' . $parametri['action'] );

				$this->assertCount( 1, $this->consegne );

				return (int) $this->consegne[0]['stato'];
			}
		);
	}

	/**
	 * A-292: la consegna amministrativa non da' il documento dello scaduto a chi redige soltanto.
	 *
	 * Il controllo sul singolo contenuto e' del meccanismo comune, dall'interfaccia
	 * 1.11.0; qui si prova che, con quella, i permessi dell'albo arrivano fino al
	 * file.
	 */
	public function test_a292_la_consegna_non_da_lo_scaduto_a_chi_redige(): void {
		$scaduto = $this->pubblicato_il( '2041-09-01 09:30:00', 'Atto scaduto' );
		$attuale = $this->pubblicato_il( '2041-10-01 09:30:00', 'Atto in corso' );

		$this->fissa_orologi( '2041-10-10 10:00:00' );

		$redattore = self::factory()->user->create( array( 'role' => RUOLO_REDATTORE ) );

		foreach ( array(
			'ruolo del redattore'           => $redattore,
			'insieme di chi redige, a mano' => $this->redattore,
		) as $chi => $utente ) {
			$this->assertSame( 404, $this->consegna_come( $utente, (int) DocumentiAtto::principale( $scaduto ) ), $chi . ': il documento dello scaduto non si consegna.' );
		}

		$this->assertSame( 200, $this->consegna_come( $this->redattore, (int) DocumentiAtto::principale( $attuale ) ), 'Controllo positivo: il documento dell\'atto in corso del suo autore si consegna.' );
		$this->assertSame( 200, $this->consegna_come( $this->pubblicatore, (int) DocumentiAtto::principale( $scaduto ) ), 'Chi pubblica riceve il documento dello scaduto.' );
	}

	/**
	 * Le voci in cima all'elenco degli atti, con il loro numero, come le stampa WordPress all'utente indicato.
	 *
	 * @param int $utente Utente.
	 * @return array<string, string> Numero per voce.
	 */
	private function voci_dell_elenco( int $utente ): array {
		return $this->come(
			$utente,
			static function () {
				set_current_screen( 'edit-' . TIPO );

				try {
					// La schermata degli atti prepara gli stati disponibili prima di stampare le voci.
					$GLOBALS['avail_post_stati'] = wp_edit_posts_query( array( 'post_type' => TIPO ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- prova: la variabile che la schermata degli atti prepara.

					$tabella = _get_list_table( 'WP_Posts_List_Table', array( 'screen' => 'edit-' . TIPO ) );

					ob_start();
					$tabella->views();
					$html = (string) ob_get_clean();
				} finally {
					set_current_screen( 'front' );
					$_GET = array();
				}

				preg_match_all( "/<li class='([a-z_-]+)'>.*?<span class=\"count\">\\(([^)]*)\\)<\\/span>/s", $html, $trovate, PREG_SET_ORDER );

				$voci = array();

				foreach ( $trovate as $voce ) {
					$voci[ $voce[1] ] = $voce[2];
				}

				return $voci;
			}
		);
	}

	/**
	 * A-371: i numeri in cima all'elenco degli atti non contano gli scaduti per chi redige soltanto.
	 *
	 * Al 10 ottobre 2041: un atto scaduto e portato a "Pubblicazione conclusa"
	 * dal compito, di un altro redattore; uno scaduto ancora pubblicato, uno in
	 * corso e una bozza di chi redige; una bozza di chi pubblica. L'elenco di chi
	 * redige mostra tre atti, e i numeri dicono tre: pubblicati 1, bozze 2,
	 * miei 2, nessuna voce per la pubblicazione conclusa. Chi pubblica e
	 * l'amministratore vedono e contano tutto.
	 */
	public function test_a371_i_numeri_non_contano_gli_scaduti_a_chi_redige(): void {
		$concluso = $this->pubblicato_il( '2041-09-01 09:30:00', 'Atto concluso' );

		$this->fissa_orologi( '2041-09-20 09:00:00' );

		$compito = $this->come(
			0,
			static function () {
				return conformita_core_esegui_compito_scadenza();
			}
		);

		$this->assertIsArray( $compito, is_wp_error( $compito ) ? $compito->get_error_message() : 'Precondizione: il compito.' );
		$this->assertSame( ChiusuraPubblicazione::CONCLUSO, get_post_status( $concluso ), 'Precondizione: il primo atto e\' concluso.' );

		$scaduto = $this->pubblicato_il( '2041-09-20 09:30:00', 'Atto scaduto ancora pubblicato' );
		$attuale = $this->pubblicato_il( '2041-10-01 09:30:00', 'Atto in corso' );
		$bozza   = $this->atto_completo();
		$altrui  = $this->atto_completo( 'normativo', array( 'post_author' => $this->pubblicatore ) );

		$this->fissa_orologi( '2041-10-10 10:00:00' );

		$this->assertTrue( conformita_core_scaduto( $scaduto ), 'Precondizione: il secondo e\' scaduto.' );
		$this->assertSame( 'publish', get_post_status( $scaduto ), 'Precondizione: e risulta ancora pubblicato.' );
		$this->assertFalse( conformita_core_scaduto( $attuale ), 'Precondizione: il terzo e\' in corso.' );

		$redattore = self::factory()->user->create( array( 'role' => RUOLO_REDATTORE ) );

		$this->scavalca_barriera(
			static function () use ( $scaduto, $attuale, $bozza, $redattore ) {
				global $wpdb;

				// Il concluso resta dell'altro redattore: uno scaduto di un altro autore non tocca "Miei".
				foreach ( array( $scaduto, $attuale, $bozza ) as $id ) {
					$wpdb->update( $wpdb->posts, array( 'post_author' => $redattore ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- prova: gli atti di chi ha il ruolo del redattore.
					clean_post_cache( $id );
				}
			}
		);

		$visibili = array( $attuale, $bozza, $altrui );
		sort( $visibili );

		$this->assertSame( $visibili, $this->elenco( $redattore ), 'Precondizione: l\'elenco di chi redige mostra tre atti.' );

		$attese = array(
			'all'     => '3',
			'mine'    => '2',
			'publish' => '1',
			'draft'   => '2',
		);

		$this->assertSame( $attese, $this->voci_dell_elenco( $redattore ), 'Chi redige: i numeri contano gli atti che vede, nessuna voce per la pubblicazione conclusa.' );

		$this->assertSame( $visibili, $this->elenco( $this->redattore ), 'Precondizione: chi redige nell\'insieme a mano vede gli stessi atti.' );
		$this->assertArrayNotHasKey( ChiusuraPubblicazione::CONCLUSO, $this->voci_dell_elenco( $this->redattore ), 'Chi redige nell\'insieme a mano: nessuna voce per la pubblicazione conclusa.' );
		$this->assertSame( '1', $this->voci_dell_elenco( $this->redattore )['publish'] ?? null, 'E un solo pubblicato.' );
		$this->assertArrayNotHasKey( 'mine', $this->voci_dell_elenco( $this->redattore ), 'Il suo solo atto e\' il concluso: niente voce "Miei", che WordPress darebbe con 1.' );

		foreach ( array(
			'chi pubblica'   => $this->pubblicatore,
			'amministratore' => $this->amministratore,
		) as $chi => $utente ) {
			$voci = $this->voci_dell_elenco( $utente );

			$this->assertSame( '5', $voci['all'] ?? null, $chi . ': conta tutti gli atti.' );
			$this->assertSame( '2', $voci['publish'] ?? null, $chi . ': anche lo scaduto pubblicato.' );
			$this->assertSame( '1', $voci[ ChiusuraPubblicazione::CONCLUSO ] ?? null, $chi . ': e il concluso.' );
		}

		$this->assertSame( 2, (int) wp_count_posts( TIPO )->publish, 'Fuori dall\'elenco degli atti i numeri di WordPress non cambiano.' );

		$this->voci_dell_elenco( $redattore );

		$fuori = $this->come(
			$redattore,
			static function () {
				return (int) wp_count_posts( TIPO, 'readable' )->publish;
			}
		);

		$this->assertSame( 2, $fuori, 'Fuori dall\'elenco, per lo stesso utente, i numeri restano quelli di WordPress.' );

		// La lettura che non risponde: prima quella degli scaduti, poi quella degli atti di chi guarda.
		global $wpdb;

		$letture = array(
			'scaduti' => 'AS stato, COUNT(1) AS quanti',
			'miei'    => 'SELECT COUNT(1) FROM ' . $wpdb->posts . ' WHERE post_type = ',
		);

		foreach ( $letture as $quale => $segno ) {
			$rompi = static function ( $sql ) use ( $segno ) {
				return false !== strpos( (string) $sql, $segno ) ? 'SELECT colonna_che_non_esiste FROM tabella_che_non_esiste' : $sql;
			};

			add_filter( 'query', $rompi );
			$zitto = $wpdb->suppress_errors( true );

			try {
				$voci = $this->voci_dell_elenco( $redattore );
			} finally {
				$wpdb->suppress_errors( $zitto );
				remove_filter( 'query', $rompi );
			}

			$this->assertArrayNotHasKey( 'mine', $voci, $quale . ' che non risponde: niente voce "Miei".' );

			if ( 'scaduti' === $quale ) {
				$this->assertArrayNotHasKey( 'publish', $voci, 'Gli scaduti che non si leggono: nessun numero dei pubblicati, mai quello pieno.' );
				$this->assertArrayNotHasKey( ChiusuraPubblicazione::CONCLUSO, $voci, 'Ne\' quello dei conclusi.' );
				$this->assertSame( '2', $voci['draft'] ?? null, 'Le bozze, che non scadono, restano contate.' );
				$this->assertSame( '2', $voci['all'] ?? null, 'E "Tutti" conta solo quelle.' );
			} else {
				$this->assertSame( '1', $voci['publish'] ?? null, 'Gli altri numeri restano giusti.' );
			}
		}

		$this->assertSame( $attese, $this->voci_dell_elenco( $redattore ), 'Controllo positivo: con le letture che rispondono, i numeri tornano.' );
	}
}
