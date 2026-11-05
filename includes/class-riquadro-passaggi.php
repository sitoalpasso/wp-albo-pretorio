<?php
/**
 * Il riquadro Pubblicazione nella schermata dell'atto.
 *
 * Su un atto in verifica, e solo per chi puo' pubblicarlo, porta i due
 * passaggi che partono da li': la pubblicazione, con il controllo sui dati
 * personali da confermare (ALBO-11), e il rimando in bozza, con il motivo. Su
 * un atto pubblicato mostra numero, inizio e fine, in sola lettura, e a chi
 * ha il permesso porta l'annullamento, con il motivo, e finche' non e'
 * scaduto la defissione anticipata, con la causa e il motivo (ALBO-22). Su
 * un atto annullato mostra in sola lettura anche data e motivo
 * dell'annullamento; su un atto defisso causa, motivo e data della
 * defissione, e l'annullamento.
 *
 * **I pulsanti stanno nel modulo della schermata**, perche' un riquadro non
 * puo' avere un modulo suo. L'invio si intercetta prima che WordPress lo tratti
 * come un salvataggio: se porta il pulsante di un passaggio, lo compie questa
 * classe con `Passaggi` e torna alla schermata, e il salvataggio non avviene.
 * Dal resto del modulo si legge soltanto la data della casella di
 * pubblicazione di WordPress, e solo se chi pubblica l'ha cambiata: e' una
 * richiesta di data di inizio, e va rifiutata se e' nel futuro.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Riquadro, invio ed esito dei passaggi.
 */
final class RiquadroPassaggi {

	/**
	 * Identificativo del riquadro.
	 *
	 * @var string
	 */
	const RIQUADRO = 'albo-pretorio-pubblicazione';

	/**
	 * Azione del gettone, completata dall'atto.
	 *
	 * @var string
	 */
	const AZIONE = 'albo_pretorio_passaggi';

	/**
	 * Nome del campo del gettone.
	 *
	 * @var string
	 */
	const CAMPO_GETTONE = 'albo_pretorio_passaggi_gettone';

	/**
	 * Nome dei due pulsanti: il valore dice quale passaggio.
	 *
	 * @var string
	 */
	const CAMPO_PASSAGGIO = 'albo_pretorio_passaggio';

	/**
	 * Nome della casella di conferma: il valore e' l'atto a cui si riferisce.
	 *
	 * @var string
	 */
	const CAMPO_CONFERMA = 'albo_pretorio_conferma_dati_personali';

	/**
	 * Nome del campo del motivo del rimando.
	 *
	 * @var string
	 */
	const CAMPO_MOTIVO = 'albo_pretorio_motivo_rimando';

	/**
	 * Nome del campo del motivo dell'annullamento.
	 *
	 * @var string
	 */
	const CAMPO_MOTIVO_ANNULLAMENTO = 'albo_pretorio_motivo_annullamento';

	/**
	 * Nome del gruppo di scelte della causa della defissione anticipata.
	 *
	 * @var string
	 */
	const CAMPO_CAUSA = 'albo_pretorio_causa_defissione';

	/**
	 * Nome del campo del motivo della defissione anticipata.
	 *
	 * @var string
	 */
	const CAMPO_MOTIVO_DEFISSIONE = 'albo_pretorio_motivo_defissione';

	/**
	 * Nome del gruppo di scelte del documento da sostituire con la versione oscurata.
	 *
	 * @var string
	 */
	const CAMPO_DOCUMENTO_OSCURATO = 'albo_pretorio_documento_da_oscurare';

	/**
	 * Nome del campo del file della versione oscurata.
	 *
	 * @var string
	 */
	const CAMPO_FILE_OSCURATO = 'albo_pretorio_versione_oscurata';

	/**
	 * Nome del campo del motivo della sostituzione per oscuramento.
	 *
	 * @var string
	 */
	const CAMPO_MOTIVO_OSCURAMENTO = 'albo_pretorio_motivo_oscuramento';

	/**
	 * Nome della casella di conferma della versione oscurata: il valore e' l'atto a cui si riferisce.
	 *
	 * @var string
	 */
	const CAMPO_CONFERMA_OSCURAMENTO = 'albo_pretorio_conferma_oscuramento';

	/**
	 * Nome del gruppo di scelte dell'effetto della rimozione sul periodo.
	 *
	 * @var string
	 */
	const CAMPO_EFFETTO = 'albo_pretorio_effetto_rimozione';

	/**
	 * Gli atti di cui il riquadro ha gia' stampato il gettone, in questa stampa.
	 *
	 * @var array<int, true>
	 */
	private static $gettoni = array();

	/**
	 * Parametro dell'indirizzo di ritorno con l'esito riuscito.
	 *
	 * @var string
	 */
	const ESITO = 'albo-passaggio';

	/**
	 * L'azione del gettone per un atto.
	 *
	 * Legata all'atto: il gettone preso dalla schermata di un atto non vale
	 * per un altro.
	 *
	 * @param int $atto_id Atto.
	 * @return string
	 */
	public static function azione( int $atto_id ): string {
		return self::AZIONE . '_' . $atto_id;
	}

	/**
	 * I casi tipici in cui un atto rivela dati delicati senza nominarli (ALBO-11).
	 *
	 * @return array<int, string>
	 */
	public static function casi_di_rivelazione_indiretta(): array {
		return array(
			__( 'richiami a norme sul collocamento mirato delle persone con disabilita\'', 'albo-pretorio-pa' ),
			__( 'congedi per assistenza a familiari', 'albo-pretorio-pa' ),
			__( 'graduatorie con punteggi legati a condizioni sociali o familiari', 'albo-pretorio-pa' ),
			__( 'provvedimenti disciplinari', 'albo-pretorio-pa' ),
			__( 'redditi e ISEE', 'albo-pretorio-pa' ),
		);
	}

	/**
	 * Aggancio a `add_meta_boxes_` del tipo: il riquadro, dove serve.
	 *
	 * @param \WP_Post|null $atto Atto della schermata.
	 */
	public static function riquadro( $atto = null ): void {
		if ( ! $atto instanceof \WP_Post || TIPO !== $atto->post_type ) {
			return;
		}

		$in_verifica = ChiusuraPubblicazione::IN_VERIFICA === $atto->post_status && current_user_can( 'publish_post', $atto->ID );

		if ( ! $in_verifica && ! in_array( $atto->post_status, array( ChiusuraPubblicazione::PUBBLICATO, ChiusuraPubblicazione::CONCLUSO, ChiusuraPubblicazione::ANNULLATO, ChiusuraPubblicazione::DEFISSO ), true ) ) {
			return;
		}

		add_meta_box(
			self::RIQUADRO,
			__( 'Pubblicazione', 'albo-pretorio-pa' ),
			array( self::class, 'mostra' ),
			TIPO,
			'normal',
			'default'
		);
	}

	/**
	 * Aggancio a `post_submitbox_misc_actions`: l'avviso nella bozza dell'atto.
	 *
	 * Il riquadro di invio di WordPress offre a chi pubblica un pulsante di
	 * pubblicazione che l'albo rifiuta, e manda in verifica solo se i dati
	 * sono gia' salvati. L'avviso lo dice prima del tentativo.
	 *
	 * @param \WP_Post|null $atto Contenuto della schermata.
	 */
	public static function avviso_invio( $atto = null ): void {
		if ( ! $atto instanceof \WP_Post || TIPO !== $atto->post_type || ! in_array( $atto->post_status, array( 'draft', 'auto-draft' ), true ) || ! current_user_can( 'edit_post', $atto->ID ) ) {
			return;
		}

		if ( ! current_user_can( 'publish_post', $atto->ID ) ) {
			printf(
				'<div class="misc-pub-section"><p>%s</p></div>',
				esc_html__( 'Per mandare l\'atto in verifica: prima salvare la bozza con i dati e i documenti, poi premere "Invia per la revisione". Se nello stesso invio si cambia anche un dato, l\'atto resta in bozza.', 'albo-pretorio-pa' )
			);
			return;
		}

		printf(
			'<div class="misc-pub-section"><p>%s</p><p>%s</p></div>',
			esc_html__( 'Per mandare l\'atto in verifica: prima salvare la bozza con i dati e i documenti, poi scegliere "In attesa di revisione" nel menu Stato e salvare di nuovo. Se nello stesso invio si cambia anche un dato, l\'atto resta in bozza.', 'albo-pretorio-pa' ),
			esc_html__( 'Il pulsante "Pubblica" di questo riquadro non pubblica l\'atto. L\'atto si pubblica quando e\' in verifica, con il pulsante "Pubblica l\'atto" del riquadro Pubblicazione.', 'albo-pretorio-pa' )
		);
	}

	/**
	 * Il contenuto del riquadro.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	public static function mostra( $atto ): void {
		if ( ! $atto instanceof \WP_Post || TIPO !== $atto->post_type ) {
			return;
		}

		self::$gettoni = array();

		if ( ChiusuraPubblicazione::PUBBLICATO === $atto->post_status ) {
			self::pubblicato( $atto );
			self::sostituzioni( $atto );
			self::oscuramento( $atto );
			self::annullamento( $atto );
			self::defissione( $atto );
			return;
		}

		if ( ChiusuraPubblicazione::CONCLUSO === $atto->post_status ) {
			self::pubblicato( $atto );
			self::sostituzioni( $atto );
			self::concluso();
			self::annullamento( $atto );
			return;
		}

		if ( ChiusuraPubblicazione::DEFISSO === $atto->post_status ) {
			self::pubblicato( $atto );
			self::sostituzioni( $atto );
			self::defisso( $atto );
			self::effetto( $atto );
			self::annullamento( $atto );
			return;
		}

		if ( ChiusuraPubblicazione::ANNULLATO === $atto->post_status ) {
			self::pubblicato( $atto );
			self::sostituzioni( $atto );
			self::annullato( $atto );
			self::effetto( $atto );
			return;
		}

		if ( ChiusuraPubblicazione::IN_VERIFICA !== $atto->post_status || ! current_user_can( 'publish_post', $atto->ID ) ) {
			return;
		}

		$atto_id = (int) $atto->ID;

		wp_nonce_field( self::azione( $atto_id ), self::CAMPO_GETTONE );

		printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%s</strong></legend>', esc_html__( 'Pubblica', 'albo-pretorio-pa' ) );
		printf( '<p>%s</p><ul class="albo-pretorio-casi">', esc_html__( 'Prima di pubblicare, controllare che l\'atto non riveli dati personali delicati, anche senza nominarli. I casi tipici sono:', 'albo-pretorio-pa' ) );

		foreach ( self::casi_di_rivelazione_indiretta() as $caso ) {
			printf( '<li>%s</li>', esc_html( $caso ) );
		}

		echo '</ul>';

		printf(
			'<p>%s</p>',
			esc_html__( 'I dati genetici, biometrici e relativi alla salute non si diffondono mai (art. 2-septies, comma 8, del d.lgs. 196/2003): un atto che li contiene non si pubblica cosi\' com\'e\'.', 'albo-pretorio-pa' )
		);

		printf(
			'<p><input type="checkbox" id="%1$s" name="%1$s" value="%2$d" /> <label for="%1$s">%3$s</label></p>',
			esc_attr( self::CAMPO_CONFERMA ),
			(int) $atto_id,
			esc_html__( 'Ho controllato i dati personali che l\'atto contiene o lascia capire, e confermo che si puo\' pubblicare.', 'albo-pretorio-pa' )
		);

		printf( '<p class="description">%s</p>', esc_html( self::annuncio_date( $atto_id ) ) );

		printf(
			'<p><button type="submit" class="button button-primary" name="%1$s" value="pubblica">%2$s</button></p></fieldset>',
			esc_attr( self::CAMPO_PASSAGGIO ),
			esc_html__( 'Pubblica l\'atto', 'albo-pretorio-pa' )
		);

		printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%s</strong></legend>', esc_html__( 'Rimanda in bozza', 'albo-pretorio-pa' ) );

		printf(
			'<p><label for="%1$s">%2$s</label><br /><textarea id="%1$s" name="%1$s" rows="3" class="large-text"></textarea></p>',
			esc_attr( self::CAMPO_MOTIVO ),
			esc_html__( 'Motivo del rimando', 'albo-pretorio-pa' )
		);

		printf( '<p class="description">%s</p>', esc_html__( 'Obbligatorio. Il motivo finisce nel registro delle modifiche, e chi redige lo legge per correggere l\'atto.', 'albo-pretorio-pa' ) );

		printf(
			'<p><button type="submit" class="button" name="%1$s" value="rimanda">%2$s</button></p></fieldset>',
			esc_attr( self::CAMPO_PASSAGGIO ),
			esc_html__( 'Rimanda in bozza', 'albo-pretorio-pa' )
		);
	}

	/**
	 * Che cosa scrivera' il sistema alla pubblicazione.
	 *
	 * @param int $atto_id Atto.
	 * @return string
	 */
	private static function annuncio_date( int $atto_id ): string {
		$tipo   = DatiAtto::tipo( $atto_id );
		$durata = null === $tipo ? null : Durate::del_tipo( (int) $tipo->term_id );

		if ( ! is_array( $durata ) ) {
			return sprintf(
				/* translators: %s: il motivo, con il tipo e dove si completa la durata. */
				__( 'L\'atto non si pubblica. %s', 'albo-pretorio-pa' ),
				DatiAtto::motivo_senza_durata( $tipo )
			);
		}

		$festivi = Festivi::scelta();

		if ( null === $festivi ) {
			$coda = __( 'Prima va scelto che cosa succede quando la data di fine cade in un giorno festivo, nella schermata Giorni festivi.', 'albo-pretorio-pa' );
		} elseif ( Festivi::ACCESO === $festivi ) {
			$coda = __( 'Se quel giorno e\' domenica o un giorno dell\'elenco dei festivi, la fine passa al primo giorno seguente non festivo.', 'albo-pretorio-pa' );
		} else {
			$coda = '';
		}

		return trim(
			sprintf(
			/* translators: %d: giorni di pubblicazione. */
				_n(
					'Alla pubblicazione il sistema assegna il numero di repertorio e scrive la data di inizio, cioe\' adesso, e la data di fine, %d giorno dopo il giorno di inizio.',
					'Alla pubblicazione il sistema assegna il numero di repertorio e scrive la data di inizio, cioe\' adesso, e la data di fine, %d giorni dopo il giorno di inizio.',
					(int) $durata['giorni'],
					'albo-pretorio-pa'
				),
				(int) $durata['giorni']
			) . ' ' . $coda
		);
	}

	/**
	 * Numero, inizio e fine di un atto pubblicato.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function pubblicato( \WP_Post $atto ): void {
		$assente = __( 'non risulta', 'albo-pretorio-pa' );
		$numero  = Repertorio::di( (int) $atto->ID );
		$inizio  = get_post_datetime( $atto, 'date', 'gmt' );
		$fine    = conformita_core_fine_pubblicazione( (int) $atto->ID );
		$giorno  = is_string( $fine ) ? DatiAtto::data_da_ingresso( $fine ) : null;
		$righe   = array(
			__( 'Numero di repertorio', 'albo-pretorio-pa' ) => null === $numero ? $assente : $numero['numero'] . '/' . $numero['anno'],
			__( 'Inizio della pubblicazione', 'albo-pretorio-pa' ) => false === $inizio ? $assente : wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $inizio->getTimestamp() ),
			__( 'Fine della pubblicazione', 'albo-pretorio-pa' ) => null === $giorno ? $assente : wp_date( (string) get_option( 'date_format' ), ( new \DateTimeImmutable( $giorno . ' 12:00:00', wp_timezone() ) )->getTimestamp() ),
		);

		echo '<dl class="albo-pretorio-dati">';

		foreach ( $righe as $etichetta => $valore ) {
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html( $etichetta ), esc_html( (string) $valore ) );
		}

		echo '</dl>';

		if ( ChiusuraPubblicazione::PUBBLICATO === $atto->post_status ) {
			printf( '<p class="description">%s</p>', esc_html__( 'Un atto pubblicato non si modifica: una correzione e\' un atto nuovo che rinvia a questo.', 'albo-pretorio-pa' ) );
		}
	}

	/**
	 * La sostituzione di un documento con la sua versione oscurata (ALBO-12), per chi pubblica.
	 *
	 * Solo su un atto pubblicato la cui fine non e' passata, letta dalla
	 * data: dopo, non c'e' piu' niente da oscurare al pubblico. Nessun
	 * documento e' gia' scelto, come per la causa della defissione: la scelta
	 * e' di chi sostituisce.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function oscuramento( \WP_Post $atto ): void {
		$atto_id = (int) $atto->ID;

		if ( ! current_user_can( 'publish_post', $atto_id ) ) {
			return;
		}

		$fine = conformita_core_fine_pubblicazione( $atto_id );

		if ( ! is_string( $fine ) || null === DatiAtto::data_da_ingresso( $fine ) || $fine < Passaggi::ora()->setTimezone( wp_timezone() )->format( 'Y-m-d' ) ) {
			return;
		}

		$principale = DocumentiAtto::principale( $atto_id );
		$documenti  = array();

		if ( null !== $principale ) {
			/* translators: %s: nome del documento. */
			$documenti[ $principale ] = sprintf( __( 'Documento principale: %s', 'albo-pretorio-pa' ), get_the_title( $principale ) );
		}

		foreach ( array_values( DocumentiAtto::ulteriori( $atto_id ) ) as $posizione => $ulteriore ) {
			/* translators: 1: posizione dell'allegato nell'elenco, 2: nome del documento. */
			$documenti[ $ulteriore ] = sprintf( __( 'Allegato %1$d: %2$s', 'albo-pretorio-pa' ), $posizione + 1, get_the_title( $ulteriore ) );
		}

		if ( array() === $documenti ) {
			return;
		}

		self::gettone( $atto_id );

		printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%s</strong></legend>', esc_html__( 'Oscura i dati in piu\' di un documento', 'albo-pretorio-pa' ) );

		printf(
			'<p>%s</p>',
			esc_html__( 'Se un documento contiene dati personali eccedenti, non pertinenti o non necessari, si carica la sua versione oscurata al posto di quella pubblicata. Numero, date e stato non cambiano, e la pubblicazione continua. Il documento di prima resta conservato fuori dalla vista pubblica: lo aprono solo chi pubblica e chi consulta gli scaduti. La sostituzione non si annulla; lo stesso documento si puo\' oscurare di nuovo. Un errore nel contenuto non si corregge cosi\': si rettifica con un nuovo atto che rinvia a questo.', 'albo-pretorio-pa' )
		);

		printf( '<fieldset><legend>%s</legend>', esc_html__( 'Documento da oscurare', 'albo-pretorio-pa' ) );

		foreach ( $documenti as $documento => $etichetta ) {
			printf(
				'<p><input type="radio" id="%1$s-%2$d" name="%1$s" value="%2$d" /> <label for="%1$s-%2$d">%3$s</label></p>',
				esc_attr( self::CAMPO_DOCUMENTO_OSCURATO ),
				(int) $documento,
				esc_html( $etichetta )
			);
		}

		echo '</fieldset>';

		printf(
			'<p><label for="%1$s">%2$s</label><br /><input type="file" id="%1$s" name="%1$s" /></p>',
			esc_attr( self::CAMPO_FILE_OSCURATO ),
			esc_html__( 'Versione oscurata del documento', 'albo-pretorio-pa' )
		);

		printf(
			'<p><label for="%1$s">%2$s</label><br /><textarea id="%1$s" name="%1$s" rows="3" class="large-text" aria-describedby="%1$s-descrizione"></textarea></p>',
			esc_attr( self::CAMPO_MOTIVO_OSCURAMENTO ),
			esc_html__( 'Motivo dell\'oscuramento', 'albo-pretorio-pa' )
		);

		printf(
			'<p class="description" id="%1$s-descrizione">%2$s</p>',
			esc_attr( self::CAMPO_MOTIVO_OSCURAMENTO ),
			esc_html__( 'Obbligatorio: quali dati si oscurano e perche\'. Il motivo finisce nel registro delle modifiche con chi, quando e le impronte delle due versioni.', 'albo-pretorio-pa' )
		);

		printf(
			'<p><input type="checkbox" id="%1$s" name="%1$s" value="%2$d" /> <label for="%1$s">%3$s</label></p>',
			esc_attr( self::CAMPO_CONFERMA_OSCURAMENTO ),
			(int) $atto_id,
			esc_html__( 'Confermo che il file caricato e\' lo stesso documento, con i soli dati in piu\' oscurati.', 'albo-pretorio-pa' )
		);

		printf(
			'<p><button type="submit" class="button" name="%1$s" value="oscura">%2$s</button></p></fieldset>',
			esc_attr( self::CAMPO_PASSAGGIO ),
			esc_html__( 'Sostituisci con la versione oscurata', 'albo-pretorio-pa' )
		);
	}

	/**
	 * Le sostituzioni per oscuramento gia\' fatte, in sola lettura, dal registro.
	 *
	 * Il collegamento al documento di prima compare solo a chi lo puo\' aprire:
	 * per gli altri la consegna risponde "non trovato".
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function sostituzioni( \WP_Post $atto ): void {
		global $wpdb;

		$voci = conformita_core_voci_registro(
			array(
				'sezione'   => SEZIONE,
				'contenuto' => (int) $atto->ID,
				'azione'    => Passaggi::AZIONE_OSCURAMENTO,
			)
		);

		// Il meccanismo comune risponde con un elenco vuoto anche a una lettura fallita: l'errore si legge dalla connessione.
		if ( ! is_array( $voci ) || '' !== (string) $wpdb->last_error ) {
			printf( '<p>%s</p>', esc_html__( 'Il registro delle modifiche non risponde: le sostituzioni per oscuramento non si leggono in questo momento.', 'albo-pretorio-pa' ) );
			return;
		}

		if ( array() === $voci ) {
			return;
		}

		$vede = ScadutiRiservati::li_vede( get_current_user_id() );

		printf( '<p><strong>%s</strong></p><ul class="albo-pretorio-sostituzioni">', esc_html__( 'Documenti sostituiti con la versione oscurata', 'albo-pretorio-pa' ) );

		foreach ( $voci as $voce ) {
			$dettagli = is_array( $voce['dettagli'] ?? null ) ? $voce['dettagli'] : array();
			$autore   = get_userdata( (int) ( $voce['utente'] ?? 0 ) );
			$istante  = $voce['istante'] instanceof \DateTimeInterface ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $voce['istante']->getTimestamp() ) : '';
			$posto    = DocumentiAtto::PRINCIPALE === ( $dettagli['posto'] ?? '' ) ? __( 'documento principale', 'albo-pretorio-pa' ) : __( 'allegato', 'albo-pretorio-pa' );

			printf(
				'<li>%1$s, %2$s, %3$s: %4$s',
				esc_html( $istante ),
				esc_html( $autore instanceof \WP_User ? $autore->display_name : __( 'utente non piu\' presente', 'albo-pretorio-pa' ) ),
				esc_html( $posto ),
				nl2br( esc_html( (string) ( $voce['motivazione'] ?? '' ) ) )
			);

			$uscente   = isset( $dettagli['uscente'] ) && is_int( $dettagli['uscente'] ) ? $dettagli['uscente'] : 0;
			$indirizzo = $vede && $uscente > 0 ? conformita_core_indirizzo_consegna_amministrativa( $uscente ) : null;

			if ( is_string( $indirizzo ) ) {
				printf( ' <a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( $indirizzo ), esc_html__( 'Apri la versione di prima', 'albo-pretorio-pa' ) );
			}

			echo '</li>';
		}

		echo '</ul>';
	}

	/**
	 * L'annullamento di un atto pubblicato, per chi ha il permesso.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function annullamento( \WP_Post $atto ): void {
		$mappa = Permessi::mappa();

		if ( is_wp_error( $mappa ) || ! isset( $mappa[ Permessi::CHIAVE_DEFISSIONE ] ) || ! current_user_can( $mappa[ Permessi::CHIAVE_DEFISSIONE ] ) ) {
			return;
		}

		self::gettone( (int) $atto->ID );

		printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%s</strong></legend>', esc_html__( 'Annulla l\'atto', 'albo-pretorio-pa' ) );

		printf(
			'<p><label for="%1$s">%2$s</label><br /><textarea id="%1$s" name="%1$s" rows="3" class="large-text" aria-describedby="%1$s-descrizione"></textarea></p>',
			esc_attr( self::CAMPO_MOTIVO_ANNULLAMENTO ),
			esc_html__( 'Motivo dell\'annullamento', 'albo-pretorio-pa' )
		);

		printf(
			'<p class="description" id="%1$s-descrizione">%2$s</p>',
			esc_attr( self::CAMPO_MOTIVO_ANNULLAMENTO ),
			in_array( $atto->post_status, array( ChiusuraPubblicazione::DEFISSO, ChiusuraPubblicazione::CONCLUSO ), true )
				? esc_html__( 'Obbligatorio. Il motivo finisce nel registro delle modifiche. L\'atto e\' gia\' fuori dalla vista pubblica e ci resta. L\'annullamento non si ritira: una correzione e\' un atto nuovo.', 'albo-pretorio-pa' )
				: esc_html__( 'Obbligatorio. Il motivo finisce nel registro delle modifiche e, fino alla data di fine, nell\'avviso che il pubblico legge al posto dell\'atto. I documenti non si scaricano piu\'. L\'annullamento non si ritira: una correzione e\' un atto nuovo.', 'albo-pretorio-pa' )
		);

		printf(
			'<p><button type="submit" class="button" name="%1$s" value="annulla">%2$s</button></p></fieldset>',
			esc_attr( self::CAMPO_PASSAGGIO ),
			esc_html__( 'Annulla l\'atto', 'albo-pretorio-pa' )
		);
	}

	/**
	 * La defissione anticipata di un atto pubblicato e non ancora scaduto, per chi ha il permesso.
	 *
	 * Le cause sono quelle dell'elenco, e nessuna e' gia' scelta: una scelta
	 * fatta dal programma e inviata come se l'avesse fatta chi defigge
	 * sarebbe una valutazione presa al suo posto.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function defissione( \WP_Post $atto ): void {
		$mappa = Permessi::mappa();

		if ( is_wp_error( $mappa ) || ! isset( $mappa[ Permessi::CHIAVE_DEFISSIONE ] ) || ! current_user_can( $mappa[ Permessi::CHIAVE_DEFISSIONE ] ) ) {
			return;
		}

		$fine = conformita_core_fine_pubblicazione( (int) $atto->ID );

		// Un atto gia' scaduto e' gia' fuori dalla vista: non c'e' niente da anticipare.
		if ( ! is_string( $fine ) || null === DatiAtto::data_da_ingresso( $fine ) || $fine < Passaggi::ora()->setTimezone( wp_timezone() )->format( 'Y-m-d' ) ) {
			return;
		}

		printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%s</strong></legend>', esc_html__( 'Togli dall\'albo prima della scadenza', 'albo-pretorio-pa' ) );

		printf(
			'<p>%s</p>',
			esc_html__( 'Si toglie un atto solo se la sua pubblicazione non doveva esserci in quella forma. Il termine di pubblicazione di un atto regolare non si accorcia (art. 124 del d.lgs. 267/2000). I dati eccedenti non si tolgono con l\'atto: si oscurano nel documento, con la parte "Oscura i dati in piu\' di un documento" qui sopra. L\'atto sparisce subito dalla vista pubblica e la fine pianificata resta nel registro.', 'albo-pretorio-pa' )
		);

		printf( '<fieldset><legend>%s</legend>', esc_html__( 'Causa', 'albo-pretorio-pa' ) );

		foreach ( Passaggi::cause_defissione() as $chiave => $spiegazione ) {
			printf(
				'<p><input type="radio" id="%1$s-%2$s" name="%1$s" value="%2$s" /> <label for="%1$s-%2$s">%3$s</label></p>',
				esc_attr( self::CAMPO_CAUSA ),
				esc_attr( $chiave ),
				esc_html( $spiegazione )
			);
		}

		echo '</fieldset>';

		printf(
			'<p><label for="%1$s">%2$s</label><br /><textarea id="%1$s" name="%1$s" rows="3" class="large-text" aria-describedby="%1$s-descrizione"></textarea></p>',
			esc_attr( self::CAMPO_MOTIVO_DEFISSIONE ),
			esc_html__( 'Motivo della defissione', 'albo-pretorio-pa' )
		);

		printf(
			'<p class="description" id="%1$s-descrizione">%2$s</p>',
			esc_attr( self::CAMPO_MOTIVO_DEFISSIONE ),
			esc_html__( 'Obbligatorio. Il motivo finisce nel registro delle modifiche con la causa, chi e quando. Per l\'ordine di un\'autorita\', gli estremi dell\'ordine. La defissione non si ritira; l\'atto si potra\' ancora annullare.', 'albo-pretorio-pa' )
		);

		self::scelte_effetto( __( 'Si puo\' rispondere adesso oppure dopo, una volta sola: l\'atto si toglie anche senza risposta.', 'albo-pretorio-pa' ) );

		printf(
			'<p><button type="submit" class="button" name="%1$s" value="defiggi">%2$s</button></p></fieldset>',
			esc_attr( self::CAMPO_PASSAGGIO ),
			esc_html__( 'Togli dall\'albo', 'albo-pretorio-pa' )
		);
	}

	/**
	 * Causa, motivo, data e fine pianificata della defissione, in sola lettura.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function defisso( \WP_Post $atto ): void {
		// Lo stato non basta: un atto defisso alla scadenza naturale non ha una defissione anticipata.
		if ( false === Passaggi::defissione_registrata( (int) $atto->ID ) ) {
			return;
		}

		$voce = Passaggi::defissione( (int) $atto->ID );

		printf( '<p><strong>%s</strong></p>', esc_html__( 'Atto tolto dall\'albo prima della scadenza', 'albo-pretorio-pa' ) );

		if ( null === $voce ) {
			printf( '<p>%s</p>', esc_html__( 'Il registro delle modifiche non risponde: causa, motivo e data della defissione non si leggono in questo momento.', 'albo-pretorio-pa' ) );
		} else {
			$cause = Passaggi::cause_defissione();

			echo '<dl class="albo-pretorio-dati">';
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Tolto dall\'albo il', 'albo-pretorio-pa' ), esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $voce['istante']->getTimestamp() ) ) );
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Fine pianificata', 'albo-pretorio-pa' ), esc_html( wp_date( (string) get_option( 'date_format' ), ( new \DateTimeImmutable( $voce['fine_pianificata'] . ' 12:00:00', wp_timezone() ) )->getTimestamp() ) ) );
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Causa', 'albo-pretorio-pa' ), esc_html( $cause[ $voce['causa'] ] ?? $voce['causa'] ) );
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Motivo', 'albo-pretorio-pa' ), nl2br( esc_html( $voce['motivo'] ) ) );
			echo '</dl>';
		}

		printf( '<p class="description">%s</p>', esc_html__( 'La fine della pubblicazione e\' il giorno prima della defissione, cosi\' che l\'atto sparisca subito dalla vista pubblica. Un atto tolto dall\'albo non si modifica e non torna pubblicato; si puo\' soltanto annullare.', 'albo-pretorio-pa' ) );
	}

	/**
	 * L'atto arrivato regolarmente alla fine (ALBO-03).
	 */
	private static function concluso(): void {
		printf( '<p><strong>%s</strong></p>', esc_html__( 'Pubblicazione conclusa', 'albo-pretorio-pa' ) );
		printf( '<p class="description">%s</p>', esc_html__( 'Il periodo di pubblicazione e\' finito alla data di fine e l\'atto e\' uscito dalla vista pubblica. Lo stato lo ha scritto il sistema il giorno dopo. Un atto concluso non si modifica; lo riapre soltanto una proroga per disservizio, e si puo\' annullare.', 'albo-pretorio-pa' ) );
	}

	/**
	 * L'effetto della rimozione sul periodo: il valore dichiarato, oppure la domanda finche' manca.
	 *
	 * Solo dove il registro ha una defissione anticipata: sull'atto tolto
	 * dall'albo e sull'annullato dopo una defissione, mai per il solo stato.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function effetto( \WP_Post $atto ): void {
		$atto_id = (int) $atto->ID;

		// Si lega all'evento registrato, non allo stato: ne' il defisso ne' l'annullato dicono se c'e' stata una defissione anticipata.
		$defisso_prima = Passaggi::defissione_registrata( $atto_id );

		if ( false === $defisso_prima ) {
			return;
		}

		if ( null === $defisso_prima ) {
			printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%1$s</strong></legend><p>%2$s</p></fieldset>', esc_html__( 'Effetto della rimozione sul periodo', 'albo-pretorio-pa' ), esc_html__( 'Il registro delle modifiche non risponde: non si legge se l\'atto e\' stato tolto dall\'albo prima della scadenza, ne\' l\'effetto dichiarato.', 'albo-pretorio-pa' ) );
			return;
		}

		$effetto = Passaggi::effetto( $atto_id );
		$effetti = Passaggi::effetti_rimozione();

		printf( '<fieldset class="albo-pretorio-passaggio"><legend><strong>%s</strong></legend>', esc_html__( 'Effetto della rimozione sul periodo', 'albo-pretorio-pa' ) );

		if ( false === $effetto ) {
			printf( '<p>%s</p></fieldset>', esc_html__( 'Il registro delle modifiche non risponde: l\'effetto dichiarato non si legge in questo momento.', 'albo-pretorio-pa' ) );
			return;
		}

		if ( null !== $effetto ) {
			$utente = get_userdata( $effetto['utente'] );

			echo '<dl class="albo-pretorio-dati">';
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Effetto dichiarato', 'albo-pretorio-pa' ), esc_html( $effetti[ $effetto['effetto'] ] ) );
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Dichiarato il', 'albo-pretorio-pa' ), esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $effetto['istante']->getTimestamp() ) ) );
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Da', 'albo-pretorio-pa' ), esc_html( $utente instanceof \WP_User ? $utente->display_name : __( 'utente non piu\' presente', 'albo-pretorio-pa' ) ) );
			echo '</dl>';
			printf( '<p class="description">%s</p></fieldset>', esc_html__( 'La dichiarazione si rende una volta sola e non si cambia.', 'albo-pretorio-pa' ) );
			return;
		}

		$mappa = Permessi::mappa();

		if ( is_wp_error( $mappa ) || ! isset( $mappa[ Permessi::CHIAVE_DEFISSIONE ] ) || ! current_user_can( $mappa[ Permessi::CHIAVE_DEFISSIONE ] ) ) {
			printf( '<p>%s</p></fieldset>', esc_html__( 'Non ancora dichiarato.', 'albo-pretorio-pa' ) );
			return;
		}

		self::gettone( $atto_id );
		self::scelte_effetto( __( 'Si risponde una volta sola, e la risposta non si cambia.', 'albo-pretorio-pa' ) );

		printf(
			'<p><button type="submit" class="button" name="%1$s" value="dichiara">%2$s</button></p></fieldset>',
			esc_attr( self::CAMPO_PASSAGGIO ),
			esc_html__( 'Dichiara l\'effetto', 'albo-pretorio-pa' )
		);
	}

	/**
	 * La domanda sull'effetto della rimozione, con i due valori e nessuno scelto.
	 *
	 * Nessun valore e' scelto in partenza: una scelta fatta dal programma e
	 * inviata come se l'avesse fatta chi dichiara sarebbe una valutazione
	 * presa al suo posto.
	 *
	 * @param string $quando La frase su quando si risponde.
	 */
	private static function scelte_effetto( string $quando ): void {
		printf( '<fieldset aria-describedby="%1$s-descrizione"><legend>%2$s</legend>', esc_attr( self::CAMPO_EFFETTO ), esc_html__( 'Che cosa ne e\' della pubblicazione?', 'albo-pretorio-pa' ) );

		foreach ( Passaggi::effetti_rimozione() as $chiave => $etichetta ) {
			printf(
				'<p><input type="radio" id="%1$s-%2$s" name="%1$s" value="%2$s" /> <label for="%1$s-%2$s">%3$s</label></p>',
				esc_attr( self::CAMPO_EFFETTO ),
				esc_attr( $chiave ),
				esc_html( $etichetta )
			);
		}

		printf(
			'<p class="description" id="%1$s-descrizione">%2$s %3$s</p></fieldset>',
			esc_attr( self::CAMPO_EFFETTO ),
			esc_html__( 'La norma impone che la diffusione cessi e non dice che cosa ne sia dell\'adempimento: lo valuta l\'amministrazione. Nessuna delle due risposte cambia date, stato, numero o visibilita\' dell\'atto, e "va rifatta" non crea l\'atto nuovo: si prepara e si pubblica come ogni altro, con il suo numero.', 'albo-pretorio-pa' ),
			esc_html( $quando )
		);
	}

	/**
	 * Il gettone del modulo, una volta sola per atto in ogni stampa del riquadro.
	 *
	 * @param int $atto_id Atto.
	 */
	private static function gettone( int $atto_id ): void {
		if ( isset( self::$gettoni[ $atto_id ] ) ) {
			return;
		}

		self::$gettoni[ $atto_id ] = true;
		wp_nonce_field( self::azione( $atto_id ), self::CAMPO_GETTONE );
	}

	/**
	 * Data e motivo dell'annullamento, in sola lettura.
	 *
	 * @param \WP_Post $atto Atto.
	 */
	private static function annullato( \WP_Post $atto ): void {
		$voce = Passaggi::annullamento( (int) $atto->ID );

		printf( '<p><strong>%s</strong></p>', esc_html__( 'Atto annullato', 'albo-pretorio-pa' ) );

		if ( null === $voce ) {
			printf( '<p>%s</p>', esc_html__( 'Il registro delle modifiche non risponde: data e motivo dell\'annullamento non si leggono in questo momento.', 'albo-pretorio-pa' ) );
		} else {
			echo '<dl class="albo-pretorio-dati">';
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Data dell\'annullamento', 'albo-pretorio-pa' ), esc_html( wp_date( $voce['giorno'] ? get_option( 'date_format' ) : get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $voce['istante']->getTimestamp() ) ) );
			printf( '<dt>%1$s</dt><dd>%2$s</dd>', esc_html__( 'Motivo', 'albo-pretorio-pa' ), nl2br( esc_html( $voce['motivo'] ) ) );
			echo '</dl>';
		}

		printf( '<p class="description">%s</p>', esc_html__( 'Un atto annullato non si modifica e non cambia piu\' stato. Fino alla data di fine il pubblico ne vede l\'avviso, senza documenti.', 'albo-pretorio-pa' ) );
	}

	/**
	 * Aggancio a `admin_action_editpost`: intercetta l'invio di un passaggio.
	 *
	 * Se l'invio non porta il pulsante di un passaggio, non fa niente e
	 * WordPress prosegue con il salvataggio.
	 */
	public static function da_editpost(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- si guarda solo se il pulsante c'e'; il gettone si verifica prima di fare qualunque cosa.
		if ( ! isset( $_POST[ self::CAMPO_PASSAGGIO ] ) ) {
			return;
		}

		wp_safe_redirect( self::elabora() );
		exit;
	}

	/**
	 * Controlla il gettone e compie il passaggio chiesto. Un rifiuto lascia il motivo.
	 *
	 * @return string Indirizzo a cui tornare.
	 */
	public static function elabora(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- il gettone si verifica qui sotto, prima di leggere qualunque altro campo.
		$atto_id   = isset( $_POST['post_ID'] ) ? absint( wp_unslash( $_POST['post_ID'] ) ) : 0;
		$gettone   = isset( $_POST[ self::CAMPO_GETTONE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::CAMPO_GETTONE ] ) ) : '';
		$indirizzo = (string) get_edit_post_link( $atto_id, 'url' );

		if ( '' === $indirizzo ) {
			$indirizzo = admin_url( 'edit.php?post_type=' . TIPO );
		}

		if ( 0 === $atto_id || ! wp_verify_nonce( $gettone, self::azione( $atto_id ) ) ) {
			return self::rifiuta(
				$atto_id,
				$indirizzo,
				new \WP_Error( 'albo_modulo_non_riconosciuto', __( 'L\'atto e\' rimasto com\'era: il modulo e\' scaduto o non e\' stato riconosciuto. Ricaricare la pagina e riprovare.', 'albo-pretorio-pa' ) )
			);
		}

		$passaggio = sanitize_key( wp_unslash( $_POST[ self::CAMPO_PASSAGGIO ] ?? '' ) );

		if ( 'pubblica' === $passaggio ) {
			$conferma  = isset( $_POST[ self::CAMPO_CONFERMA ] ) && is_string( $_POST[ self::CAMPO_CONFERMA ] ) && absint( wp_unslash( $_POST[ self::CAMPO_CONFERMA ] ) ) === $atto_id;
			$richiesta = array( 'conferma' => $conferma );
			$data      = self::data_dalla_schermata();

			if ( null !== $data ) {
				$richiesta['data_inizio'] = $data;
			}

			$esito = Passaggi::pubblica( $atto_id, $richiesta );
			$fatto = 'pubblicato';
		} elseif ( 'rimanda' === $passaggio ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- lo ripulisce Passaggi, con la regola dei testi su piu' righe.
			$motivo = isset( $_POST[ self::CAMPO_MOTIVO ] ) ? wp_unslash( $_POST[ self::CAMPO_MOTIVO ] ) : '';
			$esito  = Passaggi::rimanda_in_bozza( $atto_id, $motivo );
			$fatto  = 'rimandato';
		} elseif ( 'defiggi' === $passaggio ) {
			$causa = isset( $_POST[ self::CAMPO_CAUSA ] ) && is_string( $_POST[ self::CAMPO_CAUSA ] ) ? sanitize_key( wp_unslash( $_POST[ self::CAMPO_CAUSA ] ) ) : null;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- lo ripulisce Passaggi, con la regola dei testi su piu' righe.
			$motivo = isset( $_POST[ self::CAMPO_MOTIVO_DEFISSIONE ] ) ? wp_unslash( $_POST[ self::CAMPO_MOTIVO_DEFISSIONE ] ) : '';
			$esito  = Passaggi::defiggi_atto( $atto_id, $causa, $motivo, self::effetto_dalla_schermata() );
			$fatto  = 'defisso';
		} elseif ( 'dichiara' === $passaggio ) {
			$esito = Passaggi::dichiara_effetto( $atto_id, self::effetto_dalla_schermata() );
			$fatto = 'dichiarato';
		} elseif ( 'oscura' === $passaggio ) {
			$esito = self::oscura_dalla_schermata( $atto_id );
			$fatto = 'oscurato';
		} elseif ( 'annulla' === $passaggio ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- lo ripulisce Passaggi, con la regola dei testi su piu' righe.
			$motivo = isset( $_POST[ self::CAMPO_MOTIVO_ANNULLAMENTO ] ) ? wp_unslash( $_POST[ self::CAMPO_MOTIVO_ANNULLAMENTO ] ) : '';
			$esito  = Passaggi::annulla_atto( $atto_id, $motivo );
			$fatto  = 'annullato';
		} else {
			$esito = new \WP_Error( 'albo_passaggio_sconosciuto', __( 'L\'atto e\' rimasto com\'era: il passaggio chiesto non esiste.', 'albo-pretorio-pa' ) );
			$fatto = '';
		}

		if ( is_wp_error( $esito ) ) {
			return self::rifiuta( $atto_id, $indirizzo, $esito );
		}

		return add_query_arg( self::ESITO, $fatto, $indirizzo );
	}

	/**
	 * La sostituzione per oscuramento chiesta dal modulo.
	 *
	 * Il file e' sempre un caricamento: un percorso del server arrivato al
	 * posto del file lo rifiuta il meccanismo comune. La causa la dice il
	 * pulsante, che serve solo all'oscuramento.
	 *
	 * @param int $atto_id Atto.
	 * @return array{voce: int, documento: int}|\WP_Error
	 */
	private static function oscura_dalla_schermata( int $atto_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- il gettone e' gia' stato verificato da chi chiama.
		$documento = isset( $_POST[ self::CAMPO_DOCUMENTO_OSCURATO ] ) && is_string( $_POST[ self::CAMPO_DOCUMENTO_OSCURATO ] ) ? absint( wp_unslash( $_POST[ self::CAMPO_DOCUMENTO_OSCURATO ] ) ) : 0;
		$conferma  = isset( $_POST[ self::CAMPO_CONFERMA_OSCURAMENTO ] ) && is_string( $_POST[ self::CAMPO_CONFERMA_OSCURAMENTO ] ) && absint( wp_unslash( $_POST[ self::CAMPO_CONFERMA_OSCURAMENTO ] ) ) === $atto_id;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- lo ripulisce Passaggi, con la regola dei testi su piu' righe.
		$motivo = isset( $_POST[ self::CAMPO_MOTIVO_OSCURAMENTO ] ) ? wp_unslash( $_POST[ self::CAMPO_MOTIVO_OSCURAMENTO ] ) : '';
		// phpcs:enable

		if ( 0 === $documento ) {
			return new \WP_Error( 'albo_documento_non_scelto', __( 'Il documento resta quello di prima: va scelto quale documento sostituire con la versione oscurata.', 'albo-pretorio-pa' ) );
		}

		$file = SchedaDocumenti::file( self::CAMPO_FILE_OSCURATO );

		if ( null === $file ) {
			return new \WP_Error( 'albo_versione_oscurata_mancante', __( 'Il documento resta quello di prima: manca il file della versione oscurata.', 'albo-pretorio-pa' ) );
		}

		if ( is_wp_error( $file ) ) {
			return $file;
		}

		return Passaggi::oscura_documento(
			$atto_id,
			$documento,
			$file,
			'caricamento',
			array(
				'conferma' => $conferma,
				'causa'    => Passaggi::CAUSA_DATI_ECCEDENTI,
				'motivo'   => $motivo,
			)
		);
	}

	/**
	 * L'effetto inviato dal modulo cosi' com'e', oppure nullo se il campo manca.
	 *
	 * Non si ripulisce: una ripulitura trasformerebbe "VA_RIFATTA" in un
	 * valore valido e un valore illeggibile in nessuna scelta. Passaggi lo
	 * confronta con l'elenco chiuso dei due valori e rifiuta tutto il resto,
	 * il testo vuoto compreso: nessuna scelta e' solo il campo che manca.
	 *
	 * @return mixed
	 */
	private static function effetto_dalla_schermata() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- il gettone e' gia' stato verificato da chi chiama; il valore lo valida Passaggi contro l'elenco chiuso.
		return isset( $_POST[ self::CAMPO_EFFETTO ] ) ? wp_unslash( $_POST[ self::CAMPO_EFFETTO ] ) : null;
		// phpcs:enable
	}

	/**
	 * La data della casella di pubblicazione di WordPress, se chi pubblica l'ha cambiata.
	 *
	 * La schermata manda sempre la data dell'atto, e accanto quella di
	 * partenza nei campi nascosti: e' cambiata se una delle due non coincide,
	 * lo stesso criterio che usa WordPress.
	 *
	 * @return string|null Data nel formato della banca dati, o nullo se non e' cambiata.
	 */
	private static function data_dalla_schermata(): ?string {
		$cambiata = false;
		$valori   = array();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- il gettone e' gia' stato verificato da chi chiama.
		foreach ( array( 'aa', 'mm', 'jj', 'hh', 'mn', 'ss' ) as $unita ) {
			$valori[ $unita ] = isset( $_POST[ $unita ] ) ? absint( wp_unslash( $_POST[ $unita ] ) ) : 0;

			if ( 'ss' !== $unita && isset( $_POST[ 'hidden_' . $unita ] ) && absint( wp_unslash( $_POST[ 'hidden_' . $unita ] ) ) !== $valori[ $unita ] ) {
				$cambiata = true;
			}
		}
		// phpcs:enable

		if ( ! $cambiata ) {
			return null;
		}

		return sprintf( '%04d-%02d-%02d %02d:%02d:%02d', $valori['aa'], $valori['mm'], $valori['jj'], $valori['hh'], $valori['mn'], $valori['ss'] );
	}

	/**
	 * Lascia i motivi del rifiuto a chi ha inviato, e segna l'indirizzo di ritorno.
	 *
	 * @param int       $atto_id   Atto.
	 * @param string    $indirizzo Indirizzo della schermata.
	 * @param \WP_Error $errore    Rifiuto.
	 * @return string
	 */
	private static function rifiuta( int $atto_id, string $indirizzo, \WP_Error $errore ): string {
		$motivi = array();

		foreach ( $errore->get_error_codes() as $codice ) {
			$motivi[ (string) $codice ] = implode( ' ', $errore->get_error_messages( $codice ) );
		}

		Rifiuti::deposita( $atto_id, $motivi );

		return Rifiuti::segna_indirizzo_di_ritorno( $indirizzo, $atto_id );
	}

	/**
	 * L'avviso dell'esito riuscito, nella schermata dell'atto.
	 */
	public static function mostra_esito(): void {
		$schermata = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( null === $schermata || 'post' !== $schermata->base || TIPO !== $schermata->post_type ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- si legge un indicatore per mostrare un avviso, non si compie nessuna azione.
		$esito    = isset( $_GET[ self::ESITO ] ) ? sanitize_key( wp_unslash( $_GET[ self::ESITO ] ) ) : '';
		$messaggi = array(
			'pubblicato' => __( 'Atto pubblicato: numero, inizio e fine sono nel riquadro Pubblicazione.', 'albo-pretorio-pa' ),
			'rimandato'  => __( 'Atto rimandato in bozza: il motivo e\' nel registro delle modifiche.', 'albo-pretorio-pa' ),
			'annullato'  => __( 'Atto annullato: il motivo e\' nel registro delle modifiche e, fino alla data di fine, nell\'avviso al pubblico.', 'albo-pretorio-pa' ),
			'defisso'    => __( 'Atto tolto dall\'albo: non e\' piu\' nella vista pubblica, e causa, motivo e fine pianificata sono nel registro delle modifiche.', 'albo-pretorio-pa' ),
			'dichiarato' => __( 'Effetto della rimozione dichiarato: e\' nel registro delle modifiche, e non si cambia.', 'albo-pretorio-pa' ),
			'oscurato'   => __( 'Documento sostituito con la versione oscurata: da adesso il pubblico scarica quella, e il registro delle modifiche conserva le impronte di tutte e due.', 'albo-pretorio-pa' ),
		);

		if ( ! isset( $messaggi[ $esito ] ) ) {
			return;
		}

		printf( '<div class="notice notice-success"><p>%s</p></div>', esc_html( $messaggi[ $esito ] ) );
	}
}
