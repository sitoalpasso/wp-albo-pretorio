<?php
/**
 * I documenti dell'atto: il principale e gli allegati ulteriori.
 *
 * I file non li scrive questo componente: li deposita il meccanismo comune,
 * nella sua cartella protetta, dopo aver verificato che il server neghi
 * l'accesso diretto. Qui si decide soltanto quale allegato ha quale ruolo,
 * quando si puo' cambiare, e chi puo' toccarlo.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Deposito, sostituzione, rimozione e lettura validata dei documenti.
 */
final class DocumentiAtto {

	/**
	 * Ruolo del documento principale.
	 *
	 * @var string
	 */
	const PRINCIPALE = 'principale';

	/**
	 * Ruolo di un allegato ulteriore.
	 *
	 * @var string
	 */
	const ULTERIORE = 'ulteriore';

	/**
	 * Stati in cui i documenti si depositano e si tolgono.
	 *
	 * Solo la bozza: un atto in revisione e' gia' stato sottoposto con quei
	 * documenti, e uno pubblicato li ha gia' esposti.
	 *
	 * @var array<int, string>
	 */
	const STATI_MODIFICABILI = array( 'draft', 'auto-draft' );

	/**
	 * Stati di un atto mai pubblicato, i cui documenti non sono mai stati esposti.
	 *
	 * @var array<int, string>
	 */
	const STATI_MAI_ESPOSTI = array( 'draft', 'auto-draft', 'pending' );

	/**
	 * Variabile di interrogazione che toglie i documenti degli atti da un elenco di allegati.
	 *
	 * @var string
	 */
	const VAR_ESCLUDI = 'albo_pretorio_escludi_documenti';

	/**
	 * Aggancio a `init`: i due dati sull'atto.
	 */
	public static function da_init(): void {
		self::registra();
	}

	/**
	 * Registra i due dati sull'atto, fuori dall'interfaccia REST.
	 *
	 * @return bool
	 */
	public static function registra(): bool {
		if ( ! TipoAtto::registrazione_completa() ) {
			return false;
		}

		register_post_meta(
			TIPO,
			META_DOCUMENTO_PRINCIPALE,
			array(
				'type'         => 'integer',
				'single'       => true,
				'show_in_rest' => false,
			)
		);

		register_post_meta(
			TIPO,
			META_ALLEGATI_ULTERIORI,
			array(
				'type'         => 'array',
				'single'       => true,
				'show_in_rest' => false,
			)
		);

		return true;
	}

	/**
	 * Deposita un documento su un atto in bozza.
	 *
	 * **Il principale si sostituisce, e il vecchio sparisce del tutto**, file
	 * compreso: una bozza non e' mai stata esposta, e un documento sostituito
	 * che restasse sarebbe un file con dati personali che nessuna schermata
	 * mostra piu'. Gli ulteriori si aggiungono in fondo all'elenco.
	 *
	 * @param int                  $atto_id Atto.
	 * @param array<string, mixed> $file    Voce nella forma di `$_FILES`.
	 * @param string               $ruolo   `principale` oppure `ulteriore`.
	 * @param string               $origine `caricamento` oppure `percorso_locale`, come per il meccanismo comune.
	 * @param bool                 $lascia  Se il dato non si scrive, lascia il documento appena depositato
	 *                                      all'atto invece di cancellarlo: chi chiama cancella atto e documenti
	 *                                      insieme, verificando ogni passo. E' l'importazione, che altrimenti
	 *                                      perderebbe la traccia di un file rimasto sul disco.
	 * @return int|\WP_Error Identificativo dell'allegato, oppure errore.
	 */
	public static function deposita( int $atto_id, array $file, string $ruolo, string $origine, bool $lascia = false ) {
		$controllo = self::modificabile( $atto_id );

		if ( is_wp_error( $controllo ) ) {
			return $controllo;
		}

		if ( self::PRINCIPALE !== $ruolo && self::ULTERIORE !== $ruolo ) {
			return new \WP_Error(
				'albo_ruolo_documento_sconosciuto',
				__( 'Documento non depositato: il ruolo indicato non e\' ne\' documento principale ne\' allegato ulteriore.', 'albo-pretorio-pa' )
			);
		}

		// Le buste firmate (.p7m) si ammettono solo per questo deposito.
		$allegato = FileFirmati::durante(
			static function () use ( $atto_id, $file, $origine ) {
				return conformita_core_deposita_allegato( $atto_id, $file, array( 'origine' => $origine ) );
			}
		);

		if ( is_wp_error( $allegato ) ) {
			return $allegato;
		}

		$allegato = (int) $allegato;
		$vecchio  = null;

		if ( self::PRINCIPALE === $ruolo ) {
			$vecchio = self::principale( $atto_id );
			$scritto = update_post_meta( $atto_id, META_DOCUMENTO_PRINCIPALE, $allegato );
		} else {
			$ulteriori   = self::ulteriori( $atto_id );
			$ulteriori[] = $allegato;
			$scritto     = update_post_meta( $atto_id, META_ALLEGATI_ULTERIORI, $ulteriori );
		}

		/*
		 * **Il dato dell'atto decide, non il controllo di prima.** Fra il
		 * controllo e la scrittura un'altra richiesta puo' aver mandato l'atto
		 * in verifica o averlo pubblicato, e allora il dato non si scrive: il
		 * documento appena depositato non e' di nessuno e si toglie, e il
		 * vecchio resta al suo posto.
		 */
		if ( false === $scritto ) {
			if ( ! $lascia ) {
				wp_delete_attachment( $allegato, true );
			}

			return self::non_in_bozza();
		}

		// Si cancella solo un documento di questo atto: il dato memorizzato non si crede.
		if ( null !== $vecchio ) {
			wp_delete_attachment( $vecchio, true );
		}

		return $allegato;
	}

	/**
	 * Toglie un documento da un atto in bozza, e lo cancella con il suo file.
	 *
	 * @param int $atto_id     Atto.
	 * @param int $allegato_id Documento da togliere.
	 * @return true|\WP_Error
	 */
	public static function togli( int $atto_id, int $allegato_id ) {
		$controllo = self::modificabile( $atto_id );

		if ( is_wp_error( $controllo ) ) {
			return $controllo;
		}

		$ulteriori = self::ulteriori( $atto_id );

		if ( self::principale( $atto_id ) === $allegato_id ) {
			$scritto = delete_post_meta( $atto_id, META_DOCUMENTO_PRINCIPALE );
		} elseif ( in_array( $allegato_id, $ulteriori, true ) ) {
			$scritto = update_post_meta( $atto_id, META_ALLEGATI_ULTERIORI, array_values( array_diff( $ulteriori, array( $allegato_id ) ) ) );
		} else {
			return new \WP_Error(
				'albo_documento_non_dell_atto',
				__( 'Documento non tolto: non e\' un documento di questo atto.', 'albo-pretorio-pa' )
			);
		}

		// Il documento si cancella solo se il dato dell'atto e' cambiato davvero: altrimenti l'atto non e' piu' in bozza.
		if ( false === $scritto ) {
			return self::non_in_bozza();
		}

		wp_delete_attachment( $allegato_id, true );

		return true;
	}

	/**
	 * L'atto esiste ed e' in bozza.
	 *
	 * @param int $atto_id Atto.
	 * @return true|\WP_Error
	 */
	private static function modificabile( int $atto_id ) {
		$atto = get_post( $atto_id );

		if ( ! TipoAtto::tipo_nostro() || ! $atto instanceof \WP_Post || TIPO !== $atto->post_type ) {
			return new \WP_Error(
				'albo_non_un_atto',
				__( 'Documento non depositato: il contenuto indicato non e\' un atto.', 'albo-pretorio-pa' )
			);
		}

		if ( ! in_array( $atto->post_status, self::STATI_MODIFICABILI, true ) ) {
			return self::non_in_bozza();
		}

		return true;
	}

	/**
	 * Il rifiuto di un deposito o di una rimozione su un atto che non e' in bozza.
	 *
	 * @return \WP_Error
	 */
	private static function non_in_bozza(): \WP_Error {
		return new \WP_Error(
			'albo_documenti_non_in_bozza',
			__( 'Documenti non modificati: si caricano e si tolgono solo mentre l\'atto e\' in bozza.', 'albo-pretorio-pa' )
		);
	}

	/**
	 * Il documento principale dell'atto, o nullo.
	 *
	 * **La lettura valida il dato letto**: vale solo una riga, che indica un
	 * documento valido di questo atto.
	 *
	 * @param int $atto_id Atto.
	 * @return int|null
	 */
	public static function principale( int $atto_id ): ?int {
		$righe = get_post_meta( $atto_id, META_DOCUMENTO_PRINCIPALE, false );

		if ( ! is_array( $righe ) || 1 !== count( $righe ) ) {
			return null;
		}

		$id = self::identificativo( $righe[0] );

		return null !== $id && self::valido( $atto_id, $id ) ? $id : null;
	}

	/**
	 * Gli allegati ulteriori dell'atto, nell'ordine del deposito.
	 *
	 * Dell'elenco memorizzato si tengono solo i documenti validi di questo
	 * atto, ciascuno una volta sola e mai il principale.
	 *
	 * @param int $atto_id Atto.
	 * @return array<int, int>
	 */
	public static function ulteriori( int $atto_id ): array {
		$righe = get_post_meta( $atto_id, META_ALLEGATI_ULTERIORI, false );

		if ( ! is_array( $righe ) || 1 !== count( $righe ) || ! is_array( $righe[0] ) ) {
			return array();
		}

		$principale = self::principale( $atto_id );
		$validi     = array();

		foreach ( $righe[0] as $voce ) {
			$id = self::identificativo( $voce );

			if ( null === $id || $id === $principale || in_array( $id, $validi, true ) || ! self::valido( $atto_id, $id ) ) {
				continue;
			}

			$validi[] = $id;
		}

		return $validi;
	}

	/**
	 * Un identificativo positivo letto dalla banca dati, o nullo.
	 *
	 * @param mixed $valore Valore memorizzato.
	 * @return int|null
	 */
	private static function identificativo( $valore ): ?int {
		if ( is_int( $valore ) ) {
			return $valore > 0 ? $valore : null;
		}

		if ( is_string( $valore ) && 1 === preg_match( '/\A[1-9][0-9]*\z/', $valore ) ) {
			return (int) $valore;
		}

		return null;
	}

	/**
	 * Un allegato e' un documento valido dell'atto.
	 *
	 * Esiste, e' figlio di quell'atto, non e' nel cestino e l'ha depositato il
	 * meccanismo comune: un allegato della libreria normale ha un indirizzo
	 * diretto che nessuna scadenza chiude.
	 *
	 * @param int $atto_id     Atto.
	 * @param int $allegato_id Allegato.
	 * @return bool
	 */
	public static function valido( int $atto_id, int $allegato_id ): bool {
		if ( ! TipoAtto::tipo_nostro() ) {
			return false;
		}

		$allegato = get_post( $allegato_id );

		return $allegato instanceof \WP_Post
			&& 'attachment' === $allegato->post_type
			&& 'inherit' === $allegato->post_status
			&& $atto_id === (int) $allegato->post_parent
			&& conformita_core_allegato_protetto( $allegato_id );
	}

	/**
	 * Il punto pubblico di consegna serve questo file: e' un documento indicato dai dati dell'atto.
	 *
	 * E' la condizione che l'albo dichiara al meccanismo comune, chiamata per
	 * ultima e solo quando tutto il resto ammette (stato pubblicato, password,
	 * scadenza). **Un figlio dell'atto non basta**: la versione sostituita da
	 * un oscuramento resta figlia dell'atto e sul disco, e dal momento della
	 * sostituzione non la indica piu' nessun dato, quindi non esce (ALBO-12).
	 * L'anello del tipo consultabile, che la dichiarazione toglie al
	 * meccanismo comune, si ripete qui identico (C-176).
	 *
	 * @param mixed $allegato_id Allegato richiesto.
	 * @param mixed $atto_id     Atto dichiarato nell'indirizzo.
	 * @return bool
	 */
	public static function consegnabile( $allegato_id, $atto_id ): bool {
		$atto        = get_post( (int) $atto_id );
		$allegato_id = (int) $allegato_id;

		if ( ! $atto instanceof \WP_Post || TIPO !== $atto->post_type || ! is_post_publicly_viewable( $atto ) ) {
			return false;
		}

		$indicati = self::indicati( (int) $atto->ID );

		return null !== $indicati && in_array( $allegato_id, $indicati, true );
	}

	/**
	 * I documenti indicati dai dati dell'atto, letti dalla banca dati, o nullo se la lettura non risponde.
	 *
	 * E' la lettura delle due autorizzazioni, il punto pubblico e la consegna
	 * amministrativa, e per questo **non passa dalla memoria di WordPress**:
	 * una richiesta che avesse gia' in memoria i dati dell'atto prima che una
	 * sostituzione per oscuramento si chiuda in un'altra richiesta
	 * autorizzerebbe ancora la versione uscente. La validazione e' quella di
	 * `principale()` e `ulteriori()`: una riga sola per dato, documenti validi
	 * di questo atto, ciascuno una volta, il principale per primo.
	 *
	 * @param int $atto_id Atto.
	 * @return array<int, int>|null
	 */
	public static function indicati( int $atto_id ): ?array {
		$posti = self::posti( $atto_id );

		if ( null === $posti ) {
			return null;
		}

		return null === $posti['principale'] ? $posti['ulteriori'] : array_merge( array( $posti['principale'] ), $posti['ulteriori'] );
	}

	/**
	 * Il principale e gli allegati ulteriori, letti dalla banca dati, o nullo se la lettura non risponde.
	 *
	 * La stessa lettura di `indicati()`, con il posto di ciascun documento:
	 * serve a cio' che il pubblico vede, la scheda, il conteggio dell'elenco e
	 * il nome del file scaricato. Con una memoria persistente dei dati, una
	 * richiesta che ha letto l'atto prima che una sostituzione si chiudesse
	 * puo' rimettere in memoria i dati di prima dopo lo svuotamento: la scheda
	 * porterebbe allora alla versione uscente, che il punto pubblico non
	 * consegna, e non a quella oscurata.
	 *
	 * @param int $atto_id Atto.
	 * @return array{principale: int|null, ulteriori: array<int, int>}|null
	 */
	public static function posti( int $atto_id ): ?array {
		global $wpdb;

		$righe = Lettura::righe(
			$wpdb->prepare(
				'SELECT meta_key, meta_value FROM %i WHERE post_id = %d AND meta_key IN ( %s, %s ) ORDER BY meta_id',
				$wpdb->postmeta,
				$atto_id,
				META_DOCUMENTO_PRINCIPALE,
				META_ALLEGATI_ULTERIORI
			),
			array( 'meta_key', 'meta_value' )
		);

		if ( null === $righe ) {
			return null;
		}

		$valori = array(
			META_DOCUMENTO_PRINCIPALE => array(),
			META_ALLEGATI_ULTERIORI   => array(),
		);

		foreach ( $righe as $riga ) {
			$valori[ (string) $riga['meta_key'] ][] = (string) $riga['meta_value'];
		}

		$principale = null;

		if ( 1 === count( $valori[ META_DOCUMENTO_PRINCIPALE ] ) ) {
			$id = self::identificativo( $valori[ META_DOCUMENTO_PRINCIPALE ][0] );

			if ( null !== $id && self::valido( $atto_id, $id ) ) {
				$principale = $id;
			}
		}

		$ulteriori = array();
		$elenco    = 1 === count( $valori[ META_ALLEGATI_ULTERIORI ] ) ? maybe_unserialize( $valori[ META_ALLEGATI_ULTERIORI ][0] ) : null;

		foreach ( is_array( $elenco ) ? $elenco : array() as $voce ) {
			$id = self::identificativo( $voce );

			if ( null !== $id && $id !== $principale && ! in_array( $id, $ulteriori, true ) && self::valido( $atto_id, $id ) ) {
				$ulteriori[] = $id;
			}
		}

		return array(
			'principale' => $principale,
			'ulteriori'  => $ulteriori,
		);
	}

	/**
	 * Il documento che ha preso il posto di questo con la versione oscurata, o nullo.
	 *
	 * @param int $allegato_id Documento.
	 * @return int|null
	 */
	public static function sostituito_da( int $allegato_id ): ?int {
		$righe = get_post_meta( $allegato_id, META_SOSTITUITO_DA, false );

		return is_array( $righe ) && 1 === count( $righe ) ? self::identificativo( $righe[0] ) : null;
	}

	/**
	 * Aggancio a `admin_post_conformita_core_allegato`, prima della consegna amministrativa: un figlio non indicato e' riservato.
	 *
	 * Il documento uscente da un oscuramento contiene proprio i dati che
	 * l'oscuramento toglie: lo apre chi consulta gli scaduti o pubblica, come
	 * uno scaduto (`ScadutiRiservati::li_vede()`), e non chi redige soltanto.
	 * **La regola e' quella del punto pubblico, non il segno della
	 * sostituzione**: ogni figlio dell'atto che i dati dell'atto non indicano
	 * e' riservato, con o senza segno. Un segno mancante, su due righe o
	 * guasto, o una lettura dei dati dell'atto che non risponde, sbagliano
	 * cosi' nella direzione che chiude. I dati si leggono dalla banca dati,
	 * come per il punto pubblico (`indicati()`).
	 * Questo aggancio sa soltanto rifiutare: il resto dei controlli, il
	 * gettone compreso, lo fa il meccanismo comune dopo. Il rifiuto e' quello
	 * della consegna, "non trovato", che non dice se il file esiste.
	 */
	public static function da_admin_post_allegato(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- si legge solo per rifiutare; il gettone lo verifica il meccanismo comune.
		$allegato_id = isset( $_GET['allegato'] ) ? absint( wp_unslash( $_GET['allegato'] ) ) : 0;
		$allegato    = $allegato_id > 0 ? get_post( $allegato_id ) : null;

		if ( ! $allegato instanceof \WP_Post || 'attachment' !== $allegato->post_type || ! TipoAtto::tipo_nostro() || TIPO !== get_post_type( (int) $allegato->post_parent ) ) {
			return;
		}

		$indicati = self::indicati( (int) $allegato->post_parent );

		if ( ( null !== $indicati && in_array( $allegato_id, $indicati, true ) ) || ScadutiRiservati::li_vede( get_current_user_id() ) ) {
			return;
		}

		wp_die(
			esc_html__( 'Non trovato.', 'albo-pretorio-pa' ),
			esc_html__( 'Non trovato', 'albo-pretorio-pa' ),
			array( 'response' => 404 )
		);
	}

	/**
	 * Aggancio a `map_meta_cap`: i documenti di un atto si governano con i permessi dell'atto.
	 *
	 * Senza, un allegato si governa con i permessi della libreria dei media, e
	 * chi modifica gli articoli del sito potrebbe cancellare il documento di una
	 * delibera. **Cancellarlo non e' concesso a nessuno** per questa via: un
	 * documento si toglie dal riquadro dell'atto, che controlla lo stato
	 * dell'atto e aggiorna i suoi dati. Le funzioni interne che cancellano non
	 * passano da qui.
	 *
	 * @param array<int, string> $permessi  Permessi primitivi calcolati.
	 * @param string             $permesso  Permesso chiesto.
	 * @param int                $utente_id Utente.
	 * @param array<int, mixed>  $argomenti Argomenti del permesso.
	 * @return array<int, string>
	 */
	public static function da_map_meta_cap( $permessi, $permesso, $utente_id, $argomenti ) {
		if ( ! in_array( $permesso, array( 'edit_post', 'delete_post', 'read_post' ), true ) || ! isset( $argomenti[0] ) ) {
			return $permessi;
		}

		$allegato = get_post( (int) $argomenti[0] );

		if ( ! $allegato instanceof \WP_Post || 'attachment' !== $allegato->post_type || $allegato->post_parent <= 0 ) {
			return $permessi;
		}

		// Il tipo di un altro componente con lo stesso nome non si governa.
		if ( TIPO !== get_post_type( (int) $allegato->post_parent ) || ! TipoAtto::tipo_nostro() ) {
			return $permessi;
		}

		if ( 'delete_post' === $permesso ) {
			return array( 'do_not_allow' );
		}

		return map_meta_cap( $permesso, (int) $utente_id, (int) $allegato->post_parent );
	}

	/**
	 * Aggancio a `ajax_query_attachments_args`: la libreria a griglia non elenca i documenti degli atti.
	 *
	 * @param array<string, mixed> $argomenti Argomenti dell'interrogazione.
	 * @return array<string, mixed>
	 */
	public static function da_ajax_query_attachments_args( $argomenti ) {
		$argomenti                      = is_array( $argomenti ) ? $argomenti : array();
		$argomenti[ self::VAR_ESCLUDI ] = true;

		return $argomenti;
	}

	/**
	 * Aggancio a `pre_get_posts`: la libreria a elenco non elenca i documenti degli atti.
	 *
	 * @param \WP_Query $interrogazione Interrogazione.
	 */
	public static function da_pre_get_posts( $interrogazione ): void {
		if ( ! $interrogazione instanceof \WP_Query || ! is_admin() || ! $interrogazione->is_main_query() ) {
			return;
		}

		$schermata = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( null !== $schermata && 'upload' === $schermata->base ) {
			$interrogazione->set( self::VAR_ESCLUDI, true );
		}
	}

	/**
	 * Aggancio a `posts_where`: toglie gli allegati figli di un atto.
	 *
	 * @param string    $condizione     Condizione SQL.
	 * @param \WP_Query $interrogazione Interrogazione.
	 * @return string
	 */
	public static function da_posts_where( $condizione, $interrogazione ) {
		if ( ! $interrogazione instanceof \WP_Query || true !== $interrogazione->get( self::VAR_ESCLUDI ) || ! TipoAtto::tipo_nostro() ) {
			return $condizione;
		}

		global $wpdb;

		return $condizione . $wpdb->prepare(
			" AND {$wpdb->posts}.post_parent NOT IN ( SELECT atti.ID FROM {$wpdb->posts} AS atti WHERE atti.post_type = %s )",
			TIPO
		);
	}

	/**
	 * Aggancio a `before_delete_post`: un atto mai pubblicato porta via i suoi documenti.
	 *
	 * Senza, WordPress staccherebbe gli allegati dall'atto e li lascerebbe sul
	 * disco: documenti con dati personali che nessuna schermata mostra piu'. Un
	 * atto nel cestino vale per lo stato che aveva prima.
	 *
	 * @param int      $atto_id Contenuto che sta per essere cancellato.
	 * @param \WP_Post $atto    Contenuto.
	 */
	public static function da_before_delete_post( $atto_id, $atto = null ): void {
		$atto = $atto instanceof \WP_Post ? $atto : get_post( (int) $atto_id );

		if ( ! TipoAtto::tipo_nostro() || ! $atto instanceof \WP_Post || TIPO !== $atto->post_type ) {
			return;
		}

		$stato = 'trash' === $atto->post_status
			? (string) get_post_meta( (int) $atto->ID, '_wp_trash_meta_status', true )
			: $atto->post_status;

		if ( ! in_array( $stato, self::STATI_MAI_ESPOSTI, true ) ) {
			return;
		}

		/*
		 * Si cercano i figli depositati dal meccanismo comune, non i due dati
		 * dell'atto: un documento che i dati non indicano piu', per un guasto o
		 * per una scrittura di lato, resterebbe altrimenti sul disco. Un
		 * allegato della libreria normale non si tocca: il suo file puo' essere
		 * usato altrove.
		 */
		$figli = get_children(
			array(
				'post_parent' => (int) $atto->ID,
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'fields'      => 'ids',
			)
		);

		foreach ( is_array( $figli ) ? $figli : array() as $figlio ) {
			if ( conformita_core_allegato_protetto( (int) $figlio ) ) {
				wp_delete_attachment( (int) $figlio, true );
			}
		}
	}

	/**
	 * Toglie la registrazione dei due dati.
	 *
	 * @internal Solo per le prove.
	 */
	public static function azzera(): void {
		unregister_post_meta( TIPO, META_DOCUMENTO_PRINCIPALE );
		unregister_post_meta( TIPO, META_ALLEGATI_ULTERIORI );
	}
}
