<?php
/**
 * Il controllo del compito orario: righe A-358..A-363 (ALBO-19).
 *
 * Il battito si scrive con l'istante voluto, come lo scrive il componente
 * comune a ogni giro arrivato in fondo, e l'orologio dell'albo si fissa. Il
 * messaggio di posta si intercetta prima che esca, con `pre_wp_mail`.
 *
 * I valori attesi sono scritti per esteso: l'orologio e' il 17 ottobre 2041
 * alle 10:00 ora di Roma, cioe' le 8:00 in tempo universale; il battito delle
 * 5:00 in tempo universale si legge 07:00 ora di Roma ed e' vecchio di tre ore.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa\Tests;

use AlboPretorioPa\ControlloCompito;
use AlboPretorioPa\Lucchetti;
use AlboPretorioPa\Passaggi;
use AlboPretorioPa\SchermataControlloCompito;

/**
 * Soglia e destinatari, il messaggio quando il compito si ferma, l'avviso in bacheca.
 */
class ControlloCompitoTest extends \WP_UnitTestCase {

	use FlussoDiProva;

	/**
	 * L'ora delle prove, nel fuso del sito.
	 */
	private const ADESSO = '2041-10-17 10:00:00';

	/**
	 * Un battito di tre ore prima, in tempo universale.
	 */
	private const TRE_ORE_PRIMA = '2041-10-17 05:00:00';

	/**
	 * I messaggi intercettati.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $posta = array();

	/**
	 * Che cosa risponde l'invio: vero se riesce.
	 *
	 * @var bool
	 */
	private bool $invio_riesce = true;

	/**
	 * Assetto comune e intercettazione della posta.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->prepara_flusso();
		delete_option( \Conformita_Core_Compito_Scadenza::BATTITO );
		add_filter( 'pre_wp_mail', array( $this, 'intercetta' ), 10, 2 );
	}

	/**
	 * Ripulisce.
	 */
	public function tear_down(): void {
		remove_filter( 'pre_wp_mail', array( $this, 'intercetta' ), 10 );
		delete_option( \Conformita_Core_Compito_Scadenza::BATTITO );
		$this->smonta_flusso();

		parent::tear_down();
	}

	/**
	 * Intercetta il messaggio e risponde come l'invio.
	 *
	 * @param mixed                $risposta Risposta di chi c'era prima.
	 * @param array<string, mixed> $dati     Destinatari, oggetto, testo.
	 * @return bool
	 */
	public function intercetta( $risposta, $dati ) {
		unset( $risposta );
		$this->posta[] = $dati;

		return $this->invio_riesce;
	}

	/**
	 * Scrive il battito con l'istante indicato, in tempo universale.
	 *
	 * @param string $istante Istante.
	 */
	private function battito( string $istante ): void {
		update_option(
			\Conformita_Core_Compito_Scadenza::BATTITO,
			array(
				'istante'   => $istante,
				'contenuti' => 0,
				'falliti'   => 0,
				'completo'  => true,
			),
			false
		);
	}

	/**
	 * Salva l'impostazione con la soglia indicata.
	 *
	 * @param string $soglia Soglia.
	 */
	private function imposta( string $soglia = '2' ): void {
		$this->assertTrue( ControlloCompito::salva( $soglia, "albo@esempio.it\nserver@esempio.it", $this->pubblicatore, Passaggi::ora() ), 'Precondizione: l\'impostazione.' );
	}

	/**
	 * Una richiesta al sito nell'istante indicato: il controllo di `init`.
	 *
	 * @param string $locale Istante nel fuso del sito.
	 */
	private function richiesta( string $locale ): void {
		$this->fissa_orologi( $locale );
		wp_set_current_user( 0 );
		ControlloCompito::da_richiesta();
	}

	/**
	 * La bacheca come l'utente indicato.
	 *
	 * @param int $utente Utente.
	 * @return string
	 */
	private function bacheca( int $utente ): string {
		return $this->come(
			$utente,
			static function () {
				ob_start();
				ControlloCompito::avviso();

				return (string) ob_get_clean();
			}
		);
	}

	/**
	 * Il salvataggio dalla schermata, come l'utente indicato.
	 *
	 * @param int                  $utente  Utente.
	 * @param array<string, mixed> $campi   Campi.
	 * @param string|null          $gettone Gettone, o nullo per quello giusto.
	 * @return mixed
	 */
	private function invia( int $utente, array $campi, ?string $gettone = null ) {
		return $this->come(
			$utente,
			static function () use ( $campi, $gettone ) {
				$_POST = array( SchermataControlloCompito::CAMPO_GETTONE => $gettone ?? wp_create_nonce( SchermataControlloCompito::AZIONE ) ) + $campi;

				try {
					return SchermataControlloCompito::elabora();
				} finally {
					$_POST = array();
				}
			}
		);
	}

	/**
	 * A-358: l'impostazione accetta solo una soglia e indirizzi validi, dalla schermata solo chi pubblica.
	 */
	public function test_a358_impostazione_e_schermata(): void {
		$this->fissa_orologi( self::ADESSO );

		$buoni   = "albo@esempio.it\nserver@esempio.it";
		$rifiuti = array(
			'soglia 1'              => array( '1', $buoni, 'albo_controllo_soglia' ),
			'soglia 73'             => array( '73', $buoni, 'albo_controllo_soglia' ),
			'soglia con la virgola' => array( '2.5', $buoni, 'albo_controllo_soglia' ),
			'soglia vuota'          => array( '', $buoni, 'albo_controllo_soglia' ),
			'soglia non testo'      => array( 3, $buoni, 'albo_controllo_soglia' ),
			'nessun indirizzo'      => array( '3', " \n ", 'albo_controllo_quanti' ),
			'non un indirizzo'      => array( '3', "albo@esempio.it\nnon-un-indirizzo", 'albo_controllo_indirizzo' ),
			'sei indirizzi'         => array( '3', "a@esempio.it\nb@esempio.it\nc@esempio.it\nd@esempio.it\ne@esempio.it\nf@esempio.it", 'albo_controllo_quanti' ),
			'indirizzi non testo'   => array( '3', array( 'albo@esempio.it' ), 'albo_controllo_destinatari' ),
			'indirizzo con spazio'  => array( '3', 'albo @esempio.it', 'albo_controllo_indirizzo' ),
		);

		foreach ( $rifiuti as $caso => list( $soglia, $destinatari, $codice ) ) {
			$esito = ControlloCompito::salva( $soglia, $destinatari, $this->pubblicatore, Passaggi::ora() );
			$this->assertWPError( $esito, $caso );
			$this->assertSame( $codice, $esito->get_error_code(), $caso );
			$this->assertNull( ControlloCompito::impostazione(), $caso . ': niente salvato.' );
		}

		// Controllo positivo, con una riga vuota, uno spazio e un doppione.
		$this->assertTrue( ControlloCompito::salva( ' 3 ', "albo@esempio.it\n\n  server@esempio.it\nalbo@esempio.it", $this->pubblicatore, Passaggi::ora() ) );
		$this->assertSame(
			array(
				'soglia'      => 3,
				'destinatari' => array( 'albo@esempio.it', 'server@esempio.it' ),
				'utente'      => $this->pubblicatore,
				'istante'     => '2041-10-17 08:00:00',
			),
			ControlloCompito::impostazione()
		);

		// Un'impostazione rovinata nella banca dati si tratta come non salvata.
		foreach ( array(
			'soglia testo'       => array( 'soglia' => '3' ),
			'soglia fuori'       => array( 'soglia' => 100 ),
			'indirizzo rovinato' => array( 'destinatari' => array( 'non-un-indirizzo' ) ),
			'istante rovinato'   => array( 'istante' => '2041-02-30 08:00:00' ),
		) as $caso => $guasto ) {
			$buona = get_option( ControlloCompito::OPZIONE );
			update_option( ControlloCompito::OPZIONE, array_merge( $buona, $guasto ) );
			$this->assertNull( ControlloCompito::impostazione(), $caso );
			update_option( ControlloCompito::OPZIONE, $buona );
		}
		$this->assertNotNull( ControlloCompito::impostazione(), 'Precondizione: rimessa a posto.' );
		delete_option( ControlloCompito::OPZIONE );

		// Dalla schermata: prima del salvataggio nessun valore proposto.
		$stampata = $this->come(
			$this->pubblicatore,
			static function () {
				ob_start();
				SchermataControlloCompito::mostra();

				return (string) ob_get_clean();
			}
		);
		$this->assertMatchesRegularExpression( '/name="' . SchermataControlloCompito::CAMPO_SOGLIA . '"[^>]*value=""/', $stampata, 'Nessuna soglia proposta.' );
		$this->assertMatchesRegularExpression( '/<textarea[^>]*name="' . SchermataControlloCompito::CAMPO_DESTINATARI . '"[^>]*><\/textarea>/', $stampata, 'Nessun indirizzo proposto.' );
		$this->assertStringContainsString( 'La soglia non e&#039; ancora impostata', $stampata );

		$campi    = array(
			SchermataControlloCompito::CAMPO_SOGLIA      => '4',
			SchermataControlloCompito::CAMPO_DESTINATARI => 'albo@esempio.it',
		);
		$abbonato = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$senza = $this->invia( $this->pubblicatore, $campi, 'gettone-sbagliato' );
		$this->assertWPError( $senza );
		$this->assertSame( 'albo_controllo_gettone', $senza->get_error_code() );

		$non_permesso = $this->invia( $abbonato, $campi );
		$this->assertWPError( $non_permesso );
		$this->assertSame( 'albo_controllo_non_permesso', $non_permesso->get_error_code() );
		$this->assertNull( ControlloCompito::impostazione(), 'Rifiutati: niente salvato.' );

		$this->assertTrue( $this->invia( $this->pubblicatore, $campi ) );
		$this->assertSame( 4, ControlloCompito::impostazione()['soglia'] );
		$this->assertSame( array( 'albo@esempio.it' ), ControlloCompito::impostazione()['destinatari'] );

		$this->expectException( \WPDieException::class );
		$this->come( $abbonato, static fn () => SchermataControlloCompito::mostra() );
	}

	/**
	 * A-359: oltre la soglia parte il messaggio, ai destinatari, con la data; sotto no.
	 */
	public function test_a359_messaggio_oltre_la_soglia(): void {
		$this->assertSame( 99, has_action( 'init', array( ControlloCompito::class, 'da_richiesta' ) ), 'Il controllo gira a ogni richiesta.' );

		$this->fissa_orologi( '2041-10-17 06:00:00' );
		$this->imposta( '4' );
		$this->battito( self::TRE_ORE_PRIMA );

		// Sotto la soglia: tre ore, con la soglia a quattro.
		$this->richiesta( self::ADESSO );
		$this->assertSame( array(), $this->posta, 'Sotto la soglia nessun messaggio.' );

		// Alla soglia esatta, quattro ore: ancora niente; un secondo dopo si'.
		$this->richiesta( '2041-10-17 11:00:00' );
		$this->assertSame( array(), $this->posta, 'Alla soglia esatta nessun messaggio.' );

		$this->richiesta( '2041-10-17 11:00:01' );
		$this->assertCount( 1, $this->posta, 'Oltre la soglia parte un messaggio.' );
		$this->assertSame( array( 'albo@esempio.it', 'server@esempio.it' ), $this->posta[0]['to'] );
		$this->assertStringContainsString( 'non risulta eseguito dal 17/10/2041 07:00', $this->posta[0]['subject'] );
		$this->assertStringContainsString( 'piu\' della soglia di 4 ore', $this->posta[0]['message'] );
		$this->assertStringContainsString( 'cron di sistema', $this->posta[0]['message'] );
		$this->assertStringContainsString( SchermataControlloCompito::indirizzo(), $this->posta[0]['message'] );

		$invio = ControlloCompito::invio();
		$this->assertSame( true, $invio['riuscito'] );
		$this->assertSame( self::TRE_ORE_PRIMA, $invio['riferimento'] );
	}

	/**
	 * A-360: un messaggio per fermo, ripetuto ogni 24 ore; uno nuovo per un fermo nuovo; l'invio fallito si riprova dopo un'ora.
	 */
	public function test_a360_ripetizione_e_riprova(): void {
		$this->fissa_orologi( '2041-10-17 06:00:00' );
		$this->imposta();
		$this->battito( self::TRE_ORE_PRIMA );

		$this->richiesta( self::ADESSO );
		$this->assertCount( 1, $this->posta );

		$this->richiesta( self::ADESSO );
		$this->richiesta( '2041-10-18 09:59:59' );
		$this->assertCount( 1, $this->posta, 'Lo stesso fermo non si ripete prima di 24 ore.' );

		$this->richiesta( '2041-10-18 10:00:00' );
		$this->assertCount( 2, $this->posta, 'Dopo 24 ore si ripete.' );

		// Il compito riparte, poi si ferma di nuovo: il fermo nuovo si dice subito.
		$this->battito( '2041-10-18 09:00:00' );
		$this->richiesta( '2041-10-18 11:30:00' );
		$this->assertCount( 2, $this->posta, 'Ripartito, entro la soglia: niente.' );
		$this->richiesta( '2041-10-18 14:00:00' );
		$this->assertCount( 3, $this->posta, 'Fermo nuovo: subito, senza aspettare 24 ore dall\'ultimo.' );
		$this->assertStringContainsString( 'dal 18/10/2041 11:00', $this->posta[2]['subject'] );

		// L'invio non riesce: si riprova dopo un'ora, non prima.
		$this->battito( '2041-10-19 05:00:00' );
		$this->invio_riesce = false;
		$this->richiesta( '2041-10-19 10:00:00' );
		$this->assertCount( 4, $this->posta, 'Il tentativo c\'e\'.' );
		$this->assertFalse( ControlloCompito::invio()['riuscito'] );

		$this->richiesta( '2041-10-19 10:59:59' );
		$this->assertCount( 4, $this->posta, 'Prima di un\'ora non si riprova.' );

		$this->invio_riesce = true;
		$this->richiesta( '2041-10-19 11:00:00' );
		$this->assertCount( 5, $this->posta, 'Dopo un\'ora si riprova.' );
		$this->assertTrue( ControlloCompito::invio()['riuscito'] );
	}

	/**
	 * A-361: senza impostazione nessun messaggio, e il battito non si legge; senza battito il riferimento e' il salvataggio.
	 */
	public function test_a361_senza_impostazione_e_senza_battito(): void {
		$this->battito( self::TRE_ORE_PRIMA );

		// Senza impostazione il battito, che non si carica con le altre opzioni, non si legge nemmeno.
		$letture = 0;
		$conta   = static function ( $valore ) use ( &$letture ) {
			++$letture;
			return $valore;
		};
		add_filter( 'pre_option_' . \Conformita_Core_Compito_Scadenza::BATTITO, $conta );
		$this->richiesta( self::ADESSO );
		remove_filter( 'pre_option_' . \Conformita_Core_Compito_Scadenza::BATTITO, $conta );

		$this->assertSame( array(), $this->posta, 'Senza impostazione nessun messaggio.' );
		$this->assertNull( ControlloCompito::invio() );
		$this->assertSame( 0, $letture, 'Senza impostazione il battito non si legge.' );

		delete_option( \Conformita_Core_Compito_Scadenza::BATTITO );
		$this->fissa_orologi( self::ADESSO );
		$this->imposta();

		$this->richiesta( '2041-10-17 12:00:00' );
		$this->assertSame( array(), $this->posta, 'Due ore dal salvataggio, nessun battito: ancora entro la soglia.' );

		$this->richiesta( '2041-10-17 12:00:01' );
		$this->assertCount( 1, $this->posta, 'Nessun battito oltre la soglia dal salvataggio: il messaggio parte.' );
		$this->assertStringContainsString( 'dal 17/10/2041 10:00', $this->posta[0]['subject'], 'Il riferimento e\' il salvataggio.' );

		// Un battito rovinato vale come nessun battito.
		update_option( \Conformita_Core_Compito_Scadenza::BATTITO, array( 'istante' => 'ieri' ) );
		$this->assertSame( '2041-10-17 08:00:00', ControlloCompito::stato( Passaggi::ora() )['riferimento'] );
	}

	/**
	 * A-362: la bacheca dice a chi pubblica che manca l'impostazione, o che il compito e' fermo.
	 */
	public function test_a362_avviso_in_bacheca(): void {
		$abbonato = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		$this->fissa_orologi( self::ADESSO );

		$this->assertStringContainsString( 'Non e&#039; ancora impostato chi avvisare', $this->bacheca( $this->pubblicatore ) );
		$this->assertSame( '', $this->bacheca( $abbonato ), 'Un abbonato non vede niente.' );

		$this->fissa_orologi( '2041-10-17 06:00:00' );
		$this->imposta();
		$this->battito( '2041-10-17 07:30:00' );
		$this->fissa_orologi( self::ADESSO );
		$this->assertSame( '', $this->bacheca( $this->pubblicatore ), 'Entro la soglia nessun avviso.' );

		$this->battito( self::TRE_ORE_PRIMA );
		$avviso = $this->bacheca( $this->pubblicatore );
		$this->assertStringContainsString( 'notice-error', $avviso );
		$this->assertStringContainsString( 'non risulta eseguito dal 17/10/2041 07:00', $avviso );
		$this->assertStringNotContainsString( 'messaggio di posta', $avviso, 'Prima del tentativo non dice niente della posta.' );
		$this->assertSame( '', $this->bacheca( $abbonato ), 'Un abbonato non vede l\'avviso.' );

		$this->richiesta( self::ADESSO );
		$this->assertStringContainsString( 'Il messaggio di posta e&#039; partito', $this->bacheca( $this->pubblicatore ) );

		// Il compito vero gira, sull'ora vera: il battito e' nuovo e l'avviso sparisce.
		Passaggi::azzera_orologio();
		\Conformita_Core_Scadenza::azzera_orologio();
		$this->assertIsArray( $this->come( 0, static fn () => conformita_core_esegui_compito_scadenza() ) );
		$this->assertSame( '', $this->bacheca( $this->pubblicatore ), 'Dopo un giro riuscito l\'avviso sparisce.' );
	}

	/**
	 * A-363: con l'invio gia' in corso su un'altra connessione, questa richiesta non manda un secondo messaggio.
	 */
	public function test_a363_due_richieste_insieme(): void {
		$this->fissa_orologi( '2041-10-17 06:00:00' );
		$this->imposta();
		$this->battito( self::TRE_ORE_PRIMA );
		$this->considera_confermato();

		$altra = new \wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );

		try {
			$this->assertSame( '1', (string) $altra->get_var( $altra->prepare( 'SELECT GET_LOCK( %s, 0 )', Lucchetti::nome( ControlloCompito::LUCCHETTO ) ) ) );

			$this->richiesta( self::ADESSO );
			$this->assertSame( array(), $this->posta, 'Il lucchetto e\' di un\'altra richiesta: nessun messaggio.' );
			$this->assertNull( ControlloCompito::invio(), 'E nessun tentativo scritto.' );
		} finally {
			LucchettoUnico::rilascia_tutti( $altra );
			$altra->close();
		}

		// Controllo positivo: libero il lucchetto, il messaggio parte.
		$this->richiesta( self::ADESSO );
		$this->assertCount( 1, $this->posta );
	}

	/**
	 * A-363: l'invio scritto da un'altra richiesta dopo la prima lettura si vede sotto il lucchetto, anche se la cache delle opzioni lo ricorda assente.
	 */
	public function test_a363_rilettura_sotto_il_lucchetto(): void {
		global $wpdb;

		$this->fissa_orologi( '2041-10-17 06:00:00' );
		$this->imposta();
		$this->battito( self::TRE_ORE_PRIMA );
		$this->considera_confermato();

		// La prima richiesta legge: nessun invio, e la cache ricorda l'opzione come assente.
		$this->assertNull( ControlloCompito::invio(), 'Precondizione: nessun invio.' );

		// Nel frattempo un'altra richiesta manda il messaggio e scrive l'invio, senza passare dalla cache di questa.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Scrittura voluta senza passare dalla cache: e' l'altra richiesta.
		$wpdb->insert(
			$wpdb->options,
			array(
				'option_name'  => ControlloCompito::OPZIONE_INVIO,
				'option_value' => maybe_serialize(
					array(
						'istante'     => '2041-10-17 07:59:00',
						'riuscito'    => true,
						'riferimento' => self::TRE_ORE_PRIMA,
					)
				),
				'autoload'     => 'off',
			)
		);
		$this->assertNull( ControlloCompito::invio(), 'Precondizione: la cache non lo vede ancora.' );

		$this->richiesta( self::ADESSO );
		$this->assertSame( array(), $this->posta, 'Sotto il lucchetto si legge l\'invio vero: nessun secondo messaggio.' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Come l'altra richiesta, senza la cache.
		$wpdb->delete( $wpdb->options, array( 'option_name' => ControlloCompito::OPZIONE_INVIO ) );

		// Se la rilettura sotto il lucchetto non riesce, non si manda: riprova la richiesta dopo.
		$rompi    = static function ( $sql ) {
			return false !== strpos( (string) $sql, 'SELECT option_value FROM' ) && false !== strpos( (string) $sql, ControlloCompito::OPZIONE_INVIO ) ? 'SELECT colonna_che_non_esiste FROM tabella_che_non_esiste' : $sql;
		};
		$silenzio = $wpdb->suppress_errors( true );
		add_filter( 'query', $rompi );

		try {
			$this->richiesta( self::ADESSO );
		} finally {
			remove_filter( 'query', $rompi );
			$wpdb->suppress_errors( $silenzio );
		}

		$this->assertSame( array(), $this->posta, 'Rilettura non riuscita: nessun messaggio.' );

		// Controllo positivo: con la lettura che riesce e senza quell'invio, lo stesso giro manda il messaggio.
		$this->richiesta( self::ADESSO );
		$this->assertCount( 1, $this->posta );
	}
}
