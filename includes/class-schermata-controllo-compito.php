<?php
/**
 * La schermata del controllo del compito orario: soglia e destinatari (ALBO-19).
 *
 * Segue la regola delle impostazioni: dice che cosa fa il controllo, che
 * cosa comportano le scelte, e non propone nessun valore finche' non si salva
 * la prima volta.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Menu, schermata e invio del controllo del compito orario.
 */
final class SchermataControlloCompito {

	/**
	 * Identificativo della pagina.
	 *
	 * @var string
	 */
	const PAGINA = 'albo-pretorio-controllo-compito';

	/**
	 * Azione dell'invio, e del suo gettone di sicurezza.
	 *
	 * @var string
	 */
	const AZIONE = 'albo_pretorio_controllo_compito';

	/**
	 * Nome del campo del gettone.
	 *
	 * @var string
	 */
	const CAMPO_GETTONE = 'albo_pretorio_controllo_compito_gettone';

	/**
	 * Nome del campo della soglia.
	 *
	 * @var string
	 */
	const CAMPO_SOGLIA = 'albo_pretorio_controllo_compito_soglia';

	/**
	 * Nome del campo dei destinatari.
	 *
	 * @var string
	 */
	const CAMPO_DESTINATARI = 'albo_pretorio_controllo_compito_destinatari';

	/**
	 * Aggancio a `admin_menu`: la voce sotto il menu degli atti.
	 */
	public static function menu(): void {
		$permesso = SchermataRepertorio::permesso();

		if ( null === $permesso || ! post_type_exists( TIPO ) ) {
			return;
		}

		add_submenu_page(
			'edit.php?post_type=' . TIPO,
			__( 'Controllo del compito orario', 'albo-pretorio-pa' ),
			__( 'Controllo del compito', 'albo-pretorio-pa' ),
			$permesso,
			self::PAGINA,
			array( self::class, 'mostra' )
		);
	}

	/**
	 * Indirizzo della schermata.
	 *
	 * @return string
	 */
	public static function indirizzo(): string {
		return add_query_arg(
			array(
				'post_type' => TIPO,
				'page'      => self::PAGINA,
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Il contenuto della schermata.
	 */
	public static function mostra(): void {
		$permesso = SchermataRepertorio::permesso();

		if ( null === $permesso || ! current_user_can( $permesso ) ) {
			wp_die( esc_html__( 'Non si possiede il permesso di vedere il controllo del compito orario.', 'albo-pretorio-pa' ), 403 );
		}

		$stato  = ControlloCompito::stato( Passaggi::ora() );
		$motivo = self::preleva_rifiuto();

		echo '<div class="wrap">';
		printf( '<h1>%s</h1>', esc_html__( 'Controllo del compito orario', 'albo-pretorio-pa' ) );

		if ( null !== $motivo ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $motivo ) );
		}

		$paragrafi = array(
			__( 'Ogni ora un compito porta gli atti la cui pubblicazione e\' finita allo stato "Pubblicazione conclusa". Lo fa partire il cron di sistema del server, e ogni giro arrivato in fondo lascia un segno con l\'ora.', 'albo-pretorio-pa' ),
			__( 'Se il compito si ferma, gli atti scaduti restano comunque nascosti al pubblico, perche\' a nasconderli e\' la data di fine letta a ogni richiesta. Ma il loro stato non si aggiorna, e senza un avviso nessuno se ne accorge.', 'albo-pretorio-pa' ),
			__( 'Nessuna norma fissa dopo quanto avvisare: la soglia e i destinatari li sceglie l\'amministrazione. Una soglia corta avvisa presto, anche per un\'interruzione breve del server; una lunga avvisa meno spesso, ma piu\' tardi. Il messaggio parte una volta, poi una volta al giorno finche\' il compito resta fermo.', 'albo-pretorio-pa' ),
			__( 'Il controllo gira quando il sito riceve una richiesta, anche dal cron di sistema. Un server spento del tutto non lo vede nessun codice del sito: per quello serve un controllo esterno.', 'albo-pretorio-pa' ),
		);

		foreach ( $paragrafi as $paragrafo ) {
			printf( '<p>%s</p>', esc_html( $paragrafo ) );
		}

		self::stato_attuale( $stato );

		$impostazione = $stato['impostazione'];

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( self::AZIONE ) );
		wp_nonce_field( self::AZIONE, self::CAMPO_GETTONE );

		printf( '<h2><label for="%1$s">%2$s</label></h2>', esc_attr( self::CAMPO_SOGLIA ), esc_html__( 'Soglia, in ore', 'albo-pretorio-pa' ) );
		printf(
			'<p><input type="number" id="%1$s" name="%1$s" min="%2$d" max="%3$d" step="1" value="%4$s" aria-describedby="%1$s_aiuto" /></p><p class="description" id="%1$s_aiuto">%5$s</p>',
			esc_attr( self::CAMPO_SOGLIA ),
			(int) ControlloCompito::SOGLIA_MINIMA,
			(int) ControlloCompito::SOGLIA_MASSIMA,
			null === $impostazione ? '' : esc_attr( (string) $impostazione['soglia'] ),
			esc_html(
				sprintf(
					/* translators: 1: soglia minima, 2: soglia massima. */
					__( 'Da %1$d a %2$d ore dall\'ultimo giro riuscito.', 'albo-pretorio-pa' ),
					ControlloCompito::SOGLIA_MINIMA,
					ControlloCompito::SOGLIA_MASSIMA
				)
			)
		);

		printf( '<h2><label for="%1$s">%2$s</label></h2>', esc_attr( self::CAMPO_DESTINATARI ), esc_html__( 'A chi mandare il messaggio', 'albo-pretorio-pa' ) );
		printf(
			'<p><textarea id="%1$s" name="%1$s" rows="5" cols="60" class="regular-text code" aria-describedby="%1$s_aiuto">%2$s</textarea></p><p class="description" id="%1$s_aiuto">%3$s</p>',
			esc_attr( self::CAMPO_DESTINATARI ),
			esc_textarea( null === $impostazione ? '' : implode( "\n", $impostazione['destinatari'] ) ),
			esc_html(
				sprintf(
					/* translators: %d: numero massimo di indirizzi. */
					__( 'Un indirizzo di posta per riga, al massimo %d: di solito chi gestisce l\'albo e chi gestisce il server.', 'albo-pretorio-pa' ),
					ControlloCompito::DESTINATARI_MASSIMI
				)
			)
		);

		submit_button( __( 'Salva l\'impostazione', 'albo-pretorio-pa' ) );
		echo '</form>';

		if ( null !== $impostazione ) {
			$utente = get_userdata( $impostazione['utente'] );
			printf(
				'<p>%s</p>',
				esc_html(
					sprintf(
						/* translators: 1: nome di chi ha salvato, 2: data e ora. */
						__( 'Ultimo salvataggio: %1$s, il %2$s.', 'albo-pretorio-pa' ),
						$utente ? $utente->display_name : __( 'utente non piu\' presente', 'albo-pretorio-pa' ),
						get_date_from_gmt( $impostazione['istante'], 'd/m/Y H:i' )
					)
				)
			);
		}

		echo '</div>';
	}

	/**
	 * L'ultimo giro e se il compito risulta fermo.
	 *
	 * @param array<string, mixed> $stato Stato del controllo.
	 */
	private static function stato_attuale( array $stato ): void {
		printf( '<h2>%s</h2>', esc_html__( 'Adesso', 'albo-pretorio-pa' ) );

		$battito = $stato['battito'];
		$righe   = array(
			null === $battito
				? __( 'Il compito non ha ancora lasciato nessun giro riuscito.', 'albo-pretorio-pa' )
				: sprintf(
					/* translators: 1: data e ora, 2: atti aggiornati. */
					__( 'Ultimo giro riuscito: %1$s, con %2$d atti aggiornati.', 'albo-pretorio-pa' ),
					get_date_from_gmt( (string) $battito['istante'], 'd/m/Y H:i' ),
					(int) $battito['contenuti']
				),
		);

		if ( null === $stato['impostazione'] ) {
			$righe[] = __( 'La soglia non e\' ancora impostata: nessun avviso puo\' partire.', 'albo-pretorio-pa' );
		} else {
			$righe[] = $stato['fermo']
				? __( 'Il compito risulta fermo oltre la soglia.', 'albo-pretorio-pa' )
				: __( 'Il compito gira entro la soglia.', 'albo-pretorio-pa' );
		}

		foreach ( $righe as $riga ) {
			printf( '<p>%s</p>', esc_html( $riga ) );
		}
	}

	/**
	 * Aggancio a `admin_post_` della schermata: salva e torna alla schermata.
	 */
	public static function da_invio(): void {
		self::elabora();

		wp_safe_redirect( self::indirizzo() );
		exit;
	}

	/**
	 * Controlla gettone e permesso, poi salva. Un rifiuto lascia il motivo.
	 *
	 * @return true|\WP_Error
	 */
	public static function elabora() {
		$esito = self::salva();

		if ( is_wp_error( $esito ) ) {
			set_transient( self::chiave_rifiuto(), $esito->get_error_message(), 5 * MINUTE_IN_SECONDS );
		} else {
			delete_transient( self::chiave_rifiuto() );
		}

		return $esito;
	}

	/**
	 * Il salvataggio, dopo gettone e permesso.
	 *
	 * @return true|\WP_Error
	 */
	private static function salva() {
		$gettone = isset( $_POST[ self::CAMPO_GETTONE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::CAMPO_GETTONE ] ) ) : '';

		if ( ! wp_verify_nonce( $gettone, self::AZIONE ) ) {
			return new \WP_Error( 'albo_controllo_gettone', __( 'Impostazione non salvata: il modulo e\' scaduto o non e\' stato riconosciuto. Ricaricare la pagina e riprovare.', 'albo-pretorio-pa' ) );
		}

		$permesso = SchermataRepertorio::permesso();

		if ( null === $permesso || ! current_user_can( $permesso ) ) {
			return new \WP_Error( 'albo_controllo_non_permesso', __( 'Impostazione non salvata: non si possiede il permesso di pubblicare atti.', 'albo-pretorio-pa' ) );
		}

		$soglia = isset( $_POST[ self::CAMPO_SOGLIA ] ) && is_string( $_POST[ self::CAMPO_SOGLIA ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::CAMPO_SOGLIA ] ) ) : null;
		// Gli indirizzi arrivano interi a `ControlloCompito::salva()`, che li controlla riga per riga e rifiuta quelli che non sono indirizzi.
		$destinatari = isset( $_POST[ self::CAMPO_DESTINATARI ] ) && is_string( $_POST[ self::CAMPO_DESTINATARI ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ self::CAMPO_DESTINATARI ] ) ) : null;

		return ControlloCompito::salva( $soglia, $destinatari, get_current_user_id(), Passaggi::ora() );
	}

	/**
	 * Chiave del motivo di rifiuto, per utente.
	 *
	 * @return string
	 */
	private static function chiave_rifiuto(): string {
		return 'albo_pretorio_controllo_compito_rifiuto_' . get_current_user_id();
	}

	/**
	 * Preleva il motivo dell'ultimo rifiuto, e lo consuma.
	 *
	 * @return string|null
	 */
	private static function preleva_rifiuto(): ?string {
		$motivo = get_transient( self::chiave_rifiuto() );

		if ( false === $motivo ) {
			return null;
		}

		delete_transient( self::chiave_rifiuto() );

		return (string) $motivo;
	}
}
