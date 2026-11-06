<?php
/**
 * Il controllo del compito orario: l'avviso quando il battito invecchia (ALBO-19).
 *
 * Il compito alla scadenza del componente comune lascia un battito a ogni
 * giro arrivato in fondo. Qui si guarda quel battito: piu' vecchio della
 * soglia scelta dall'amministrazione, parte un messaggio di posta ai
 * destinatari indicati e la bacheca lo dice a chi pubblica. Gli atti scaduti
 * restano nascosti comunque, per la data letta: l'avviso serve perche' lo
 * stato degli atti non si aggiorna piu', e senza nessuno se ne accorgerebbe.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Impostazione, stato, invio del messaggio e avviso in bacheca.
 */
final class ControlloCompito {

	/**
	 * L'impostazione: soglia, destinatari, chi l'ha salvata e quando.
	 *
	 * @var string
	 */
	const OPZIONE = 'albo_pretorio_controllo_compito';

	/**
	 * L'ultimo tentativo di invio.
	 *
	 * @var string
	 */
	const OPZIONE_INVIO = 'albo_pretorio_controllo_compito_invio';

	/**
	 * La soglia piu' bassa, in ore: il compito gira ogni ora.
	 *
	 * @var int
	 */
	const SOGLIA_MINIMA = 2;

	/**
	 * La soglia piu' alta, in ore.
	 *
	 * @var int
	 */
	const SOGLIA_MASSIMA = 72;

	/**
	 * Quanti indirizzi al massimo.
	 *
	 * @var int
	 */
	const DESTINATARI_MASSIMI = 5;

	/**
	 * Dopo quanto si ripete il messaggio, se il compito resta fermo.
	 *
	 * @var int
	 */
	const RIPETIZIONE = DAY_IN_SECONDS;

	/**
	 * Dopo quanto si riprova un invio non riuscito.
	 *
	 * @var int
	 */
	const RIPROVA = HOUR_IN_SECONDS;

	/**
	 * Il lucchetto dell'invio: due richieste insieme non mandano due messaggi.
	 *
	 * @var string
	 */
	const LUCCHETTO = 'albo_controllo_compito';

	/**
	 * L'impostazione salvata, o nulla se manca o non si legge.
	 *
	 * @return array{soglia: int, destinatari: array<int, string>, utente: int, istante: string}|null
	 */
	public static function impostazione(): ?array {
		$valore = get_option( self::OPZIONE, null );

		if ( ! is_array( $valore ) || array_keys( $valore ) !== array( 'soglia', 'destinatari', 'utente', 'istante' ) ) {
			return null;
		}

		if ( ! is_int( $valore['soglia'] ) || $valore['soglia'] < self::SOGLIA_MINIMA || $valore['soglia'] > self::SOGLIA_MASSIMA ) {
			return null;
		}

		if ( ! is_array( $valore['destinatari'] ) || ! array_is_list( $valore['destinatari'] ) || array() === $valore['destinatari'] || count( $valore['destinatari'] ) > self::DESTINATARI_MASSIMI ) {
			return null;
		}

		foreach ( $valore['destinatari'] as $indirizzo ) {
			if ( ! is_string( $indirizzo ) || sanitize_email( $indirizzo ) !== $indirizzo || ! is_email( $indirizzo ) ) {
				return null;
			}
		}

		if ( ! is_int( $valore['utente'] ) || ! is_string( $valore['istante'] ) || null === self::istante( $valore['istante'] ) ) {
			return null;
		}

		return $valore;
	}

	/**
	 * Salva l'impostazione, dopo averla controllata.
	 *
	 * @param mixed              $soglia      Soglia in ore, come arriva dal modulo.
	 * @param mixed              $destinatari Indirizzi, uno per riga.
	 * @param int                $utente      Chi salva.
	 * @param \DateTimeImmutable $adesso      Istante del salvataggio.
	 * @return true|\WP_Error
	 */
	public static function salva( $soglia, $destinatari, int $utente, \DateTimeImmutable $adesso ) {
		if ( ! is_string( $soglia ) || 1 !== preg_match( '/^\d{1,3}$/D', trim( $soglia ) ) || (int) $soglia < self::SOGLIA_MINIMA || (int) $soglia > self::SOGLIA_MASSIMA ) {
			return new \WP_Error(
				'albo_controllo_soglia',
				sprintf(
					/* translators: 1: soglia minima, 2: soglia massima. */
					__( 'Impostazione non salvata: la soglia e\' un numero intero di ore da %1$d a %2$d.', 'albo-pretorio-pa' ),
					self::SOGLIA_MINIMA,
					self::SOGLIA_MASSIMA
				)
			);
		}

		if ( ! is_string( $destinatari ) ) {
			return new \WP_Error( 'albo_controllo_destinatari', __( 'Impostazione non salvata: gli indirizzi non sono arrivati come testo. Ricaricare la pagina e riprovare.', 'albo-pretorio-pa' ) );
		}

		$elenco = array();

		foreach ( preg_split( '/\R/', $destinatari ) as $riga ) {
			$riga = trim( $riga );

			if ( '' === $riga ) {
				continue;
			}

			if ( sanitize_email( $riga ) !== $riga || ! is_email( $riga ) ) {
				return new \WP_Error(
					'albo_controllo_indirizzo',
					sprintf(
						/* translators: %s: la riga che non e' un indirizzo. */
						__( 'Impostazione non salvata: "%s" non e\' un indirizzo di posta. Un indirizzo per riga.', 'albo-pretorio-pa' ),
						$riga
					)
				);
			}

			$elenco[] = $riga;
		}

		$elenco = array_values( array_unique( $elenco ) );

		if ( array() === $elenco || count( $elenco ) > self::DESTINATARI_MASSIMI ) {
			return new \WP_Error(
				'albo_controllo_quanti',
				sprintf(
					/* translators: %d: numero massimo di indirizzi. */
					__( 'Impostazione non salvata: servono da uno a %d indirizzi di posta.', 'albo-pretorio-pa' ),
					self::DESTINATARI_MASSIMI
				)
			);
		}

		$valore = array(
			'soglia'      => (int) $soglia,
			'destinatari' => $elenco,
			'utente'      => $utente,
			'istante'     => $adesso->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
		);

		update_option( self::OPZIONE, $valore, true );

		if ( self::impostazione() !== $valore ) {
			return new \WP_Error( 'albo_controllo_non_scritto', __( 'Impostazione non salvata: la banca dati non ha confermato la scrittura. Riprovare.', 'albo-pretorio-pa' ) );
		}

		return true;
	}

	/**
	 * Lo stato del compito rispetto alla soglia.
	 *
	 * Il riferimento e' l'ultimo battito; senza nessun battito, il salvataggio
	 * dell'impostazione, cosi' un compito che non e' mai partito non tace per
	 * sempre.
	 *
	 * @param \DateTimeImmutable $adesso Istante del controllo.
	 * @return array{impostazione: array<string, mixed>|null, battito: array<string, mixed>|null, riferimento: string|null, fermo: bool}
	 */
	public static function stato( \DateTimeImmutable $adesso ): array {
		$impostazione = self::impostazione();
		$battito      = \conformita_core_battito_compito_scadenza();
		$battito      = is_array( $battito ) && null !== self::istante( (string) ( $battito['istante'] ?? '' ) ) ? $battito : null;

		if ( null === $impostazione ) {
			return array(
				'impostazione' => null,
				'battito'      => $battito,
				'riferimento'  => null,
				'fermo'        => false,
			);
		}

		$riferimento = null === $battito ? $impostazione['istante'] : (string) $battito['istante'];
		$quando      = self::istante( $riferimento );

		return array(
			'impostazione' => $impostazione,
			'battito'      => $battito,
			'riferimento'  => $riferimento,
			'fermo'        => null !== $quando && $adesso->getTimestamp() - $quando->getTimestamp() > $impostazione['soglia'] * HOUR_IN_SECONDS,
		);
	}

	/**
	 * Aggancio a `init`: se il compito e' fermo oltre la soglia, il messaggio.
	 */
	public static function da_richiesta(): void {
		// Senza l'avvio arrivato in fondo il meccanismo comune puo' mancare, e il compito non c'e'.
		if ( ! Avvio::registrata() ) {
			return;
		}

		self::controlla( Passaggi::ora() );
	}

	/**
	 * Controlla e, se serve, manda il messaggio.
	 *
	 * @param \DateTimeImmutable $adesso Istante del controllo.
	 * @return bool|null Vero se il messaggio e' partito, falso se l'invio non e' riuscito, nullo se non serviva o non toccava a questa richiesta.
	 */
	public static function controlla( \DateTimeImmutable $adesso ): ?bool {
		// Prima l'impostazione, che e' fra le opzioni caricate a ogni richiesta: senza, il battito non si legge nemmeno.
		if ( null === self::impostazione() ) {
			return null;
		}

		$stato = self::stato( $adesso );

		if ( ! $stato['fermo'] || ! self::tocca( self::invio(), (string) $stato['riferimento'], $adesso ) ) {
			return null;
		}

		if ( ! Lucchetti::prendi( Lucchetti::nome( self::LUCCHETTO ), 0 ) ) {
			return null;
		}

		try {
			// Riletto sotto il lucchetto, dalla banca dati e non dalla cache: un'altra richiesta puo' averlo appena mandato. Se la lettura non riesce non si manda: riprova la richiesta dopo.
			$ultimo = self::invio_dalla_banca_dati();

			if ( false === $ultimo || ! self::tocca( $ultimo, (string) $stato['riferimento'], $adesso ) ) {
				return null;
			}

			$riuscito = self::manda( $stato['impostazione'], (string) $stato['riferimento'] );

			update_option(
				self::OPZIONE_INVIO,
				array(
					'istante'     => $adesso->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
					'riuscito'    => $riuscito,
					'riferimento' => (string) $stato['riferimento'],
				),
				false
			);

			return $riuscito;
		} finally {
			Lucchetti::lascia( Lucchetti::nome( self::LUCCHETTO ) );
		}
	}

	/**
	 * L'ultimo tentativo di invio, o nulla.
	 *
	 * @return array{istante: string, riuscito: bool, riferimento: string}|null
	 */
	public static function invio(): ?array {
		return self::valida_invio( get_option( self::OPZIONE_INVIO, null ) );
	}

	/**
	 * L'ultimo tentativo di invio letto direttamente dalla banca dati.
	 *
	 * La cache delle opzioni puo' ricordare l'opzione come assente anche dopo
	 * che un'altra richiesta l'ha scritta, e con una cache persistente puo'
	 * ricordarne un valore vecchio. Sotto il lucchetto serve il valore vero.
	 *
	 * @return array{istante: string, riuscito: bool, riferimento: string}|null|false Falso se la lettura non e' riuscita.
	 */
	private static function invio_dalla_banca_dati() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Lettura voluta senza cache, sotto il lucchetto.
		$grezzo = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::OPZIONE_INVIO ) );

		if ( '' !== $wpdb->last_error ) {
			return false;
		}

		return null === $grezzo ? null : self::valida_invio( maybe_unserialize( $grezzo ) );
	}

	/**
	 * Il tentativo di invio se il valore e' ben formato, o nulla.
	 *
	 * @param mixed $valore Valore letto.
	 * @return array{istante: string, riuscito: bool, riferimento: string}|null
	 */
	private static function valida_invio( $valore ): ?array {
		if ( ! is_array( $valore ) || ! isset( $valore['istante'], $valore['riuscito'], $valore['riferimento'] ) || ! is_string( $valore['istante'] ) || ! is_bool( $valore['riuscito'] ) || ! is_string( $valore['riferimento'] ) || null === self::istante( $valore['istante'] ) ) {
			return null;
		}

		return array(
			'istante'     => $valore['istante'],
			'riuscito'    => $valore['riuscito'],
			'riferimento' => $valore['riferimento'],
		);
	}

	/**
	 * Se tocca mandare il messaggio, dato l'ultimo tentativo.
	 *
	 * Un fermo nuovo, cioe' un riferimento diverso da quello dell'ultimo
	 * tentativo, si dice subito. Lo stesso fermo si ripete ogni 24 ore; un
	 * invio non riuscito si riprova dopo un'ora.
	 *
	 * @param array<string, mixed>|null $invio       Ultimo tentativo.
	 * @param string                    $riferimento Riferimento del fermo.
	 * @param \DateTimeImmutable        $adesso      Istante.
	 * @return bool
	 */
	private static function tocca( ?array $invio, string $riferimento, \DateTimeImmutable $adesso ): bool {
		if ( null === $invio || $invio['riferimento'] !== $riferimento ) {
			return true;
		}

		$ultimo = self::istante( $invio['istante'] );

		if ( null === $ultimo ) {
			return true;
		}

		return $adesso->getTimestamp() - $ultimo->getTimestamp() >= ( $invio['riuscito'] ? self::RIPETIZIONE : self::RIPROVA );
	}

	/**
	 * Manda il messaggio ai destinatari.
	 *
	 * @param array<string, mixed> $impostazione Impostazione.
	 * @param string               $riferimento  Istante del riferimento, UTC.
	 * @return bool
	 */
	private static function manda( array $impostazione, string $riferimento ): bool {
		$dal = get_date_from_gmt( $riferimento, 'd/m/Y H:i' );

		$oggetto = sprintf(
			/* translators: 1: nome del sito, 2: data e ora dell'ultimo giro riuscito. */
			__( '[%1$s] Albo pretorio: il compito orario non risulta eseguito dal %2$s', 'albo-pretorio-pa' ),
			wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			$dal
		);

		$testo = implode(
			"\n\n",
			array(
				sprintf(
					/* translators: 1: data e ora, 2: soglia in ore. */
					__( 'Il compito orario dell\'albo pretorio non risulta arrivato in fondo dal %1$s, piu\' della soglia di %2$d ore.', 'albo-pretorio-pa' ),
					$dal,
					$impostazione['soglia']
				),
				__( 'Gli atti scaduti restano nascosti al pubblico, perche\' a nasconderli e\' la data di fine letta a ogni richiesta. Ma il loro stato non passa a "Pubblicazione conclusa", e di solito vuol dire che il cron di sistema del server non chiama piu\' WordPress.', 'albo-pretorio-pa' ),
				__( 'Che cosa fare: chiedere a chi gestisce il server di controllare il cron di sistema. Quando il compito riparte, al primo giro gli atti rimasti indietro si aggiornano da soli.', 'albo-pretorio-pa' ),
				sprintf(
					/* translators: %s: indirizzo della schermata. */
					__( 'L\'impostazione di questo avviso: %s', 'albo-pretorio-pa' ),
					SchermataControlloCompito::indirizzo()
				),
			)
		);

		return (bool) wp_mail( $impostazione['destinatari'], $oggetto, $testo );
	}

	/**
	 * Aggancio a `admin_notices`: a chi pubblica, l'impostazione che manca o il compito fermo.
	 */
	public static function avviso(): void {
		$permesso = SchermataRepertorio::permesso();

		if ( ! Avvio::registrata() || null === $permesso || ! current_user_can( $permesso ) ) {
			return;
		}

		$stato = self::stato( Passaggi::ora() );

		if ( null === $stato['impostazione'] ) {
			printf(
				'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
				esc_html__( 'Non e\' ancora impostato chi avvisare se il compito orario dell\'albo si ferma.', 'albo-pretorio-pa' ),
				esc_url( SchermataControlloCompito::indirizzo() ),
				esc_html__( 'Apri il controllo del compito orario', 'albo-pretorio-pa' )
			);

			return;
		}

		if ( ! $stato['fermo'] ) {
			return;
		}

		$invio = self::invio();
		$posta = null !== $invio && $invio['riferimento'] === $stato['riferimento']
			? ( $invio['riuscito'] ? __( 'Il messaggio di posta e\' partito.', 'albo-pretorio-pa' ) : __( 'Il messaggio di posta non e\' partito: si riprova fra un\'ora.', 'albo-pretorio-pa' ) )
			: '';

		printf(
			'<div class="notice notice-error"><p>%1$s %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %s: data e ora dell'ultimo giro riuscito. */
					__( 'Il compito orario dell\'albo non risulta eseguito dal %s: gli atti scaduti restano nascosti, ma il loro stato non si aggiorna. Va controllato il cron di sistema del server.', 'albo-pretorio-pa' ),
					get_date_from_gmt( (string) $stato['riferimento'], 'd/m/Y H:i' )
				)
			),
			esc_html( $posta ),
			esc_url( SchermataControlloCompito::indirizzo() ),
			esc_html__( 'Apri il controllo del compito orario', 'albo-pretorio-pa' )
		);
	}

	/**
	 * Un istante UTC nella forma `Y-m-d H:i:s`, o nulla se non lo e'.
	 *
	 * @param string $testo Istante.
	 * @return \DateTimeImmutable|null
	 */
	public static function istante( string $testo ): ?\DateTimeImmutable {
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $testo ) ) {
			return null;
		}

		$istante = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $testo, new \DateTimeZone( 'UTC' ) );

		return false === $istante || $istante->format( 'Y-m-d H:i:s' ) !== $testo ? null : $istante;
	}
}
