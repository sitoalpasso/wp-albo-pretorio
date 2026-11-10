<?php
/**
 * Gli atti scaduti restano riservati anche in amministrazione (ALBO-34).
 *
 * Un atto la cui pubblicazione e' finita si consulta con il permesso apposito.
 * Chi non ha ne' quello ne' il permesso di pubblicare, cioe' chi redige
 * soltanto, non apre, non legge e non cancella un atto scaduto, non ne legge i
 * documenti e non lo trova nell'elenco degli atti. Chi pubblica conserva i
 * passaggi che partono da un atto scaduto, come l'annullamento.
 *
 * La scadenza e' quella del meccanismo comune, letta nell'istante: vale anche
 * se il compito pianificato non e' mai partito, e una data di fine non
 * leggibile vale come scaduta. Conta soltanto per gli stati che hanno una
 * pubblicazione: una bozza una data di fine non l'ha.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Lo scaduto in amministrazione, per chi redige soltanto.
 */
final class ScadutiRiservati {

	/**
	 * Gli stati di un atto che ha avuto una pubblicazione.
	 *
	 * @var array<int, string>
	 */
	const STATI = array( ChiusuraPubblicazione::PUBBLICATO, ChiusuraPubblicazione::CONCLUSO, ChiusuraPubblicazione::ANNULLATO, ChiusuraPubblicazione::DEFISSO );

	/**
	 * L'utente puo' vedere gli scaduti: consulta o pubblica.
	 *
	 * Senza la corrispondenza dei permessi la risposta e' no: si sbaglia nella
	 * direzione che chiude.
	 *
	 * @param int $utente Utente.
	 * @return bool
	 */
	public static function li_vede( int $utente ): bool {
		$mappa = Permessi::mappa();

		if ( is_wp_error( $mappa ) || empty( $mappa[ Permessi::CHIAVE_CONSULTAZIONE ] ) || empty( $mappa['publish_posts'] ) ) {
			return false;
		}

		return user_can( $utente, $mappa[ Permessi::CHIAVE_CONSULTAZIONE ] ) || user_can( $utente, $mappa['publish_posts'] );
	}

	/**
	 * L'atto e' scaduto: ha avuto una pubblicazione e la sua fine e' passata.
	 *
	 * @param int $atto_id Atto.
	 * @return bool
	 */
	public static function scaduto( int $atto_id ): bool {
		$atto = get_post( $atto_id );

		if ( ! $atto instanceof \WP_Post || TIPO !== $atto->post_type || ! TipoAtto::tipo_nostro() ) {
			return false;
		}

		return in_array( $atto->post_status, self::STATI, true ) && true === conformita_core_scaduto( $atto_id );
	}

	/**
	 * Aggancio a `map_meta_cap`: lo scaduto non si apre a chi non lo vede.
	 *
	 * I documenti dell'atto chiedono gli stessi permessi all'atto
	 * (`DocumentiAtto::da_map_meta_cap()`), quindi lo seguono.
	 *
	 * @param array<int, string> $permessi  Permessi primitivi calcolati.
	 * @param string             $permesso  Permesso chiesto.
	 * @param int                $utente_id Utente.
	 * @param array<int, mixed>  $argomenti Argomenti del permesso.
	 * @return array<int, string>
	 */
	public static function da_map_meta_cap( $permessi, $permesso, $utente_id, $argomenti ) {
		if ( ! in_array( $permesso, array( 'edit_post', 'delete_post', 'read_post' ), true ) || ! isset( $argomenti[0] ) || ! is_numeric( $argomenti[0] ) ) {
			return $permessi;
		}

		if ( ! self::scaduto( (int) $argomenti[0] ) || self::li_vede( (int) $utente_id ) ) {
			return $permessi;
		}

		return array( 'do_not_allow' );
	}

	/**
	 * Aggancio a `posts_where`: l'elenco degli atti non mostra gli scaduti a chi non li vede.
	 *
	 * Vale per l'interrogazione principale della schermata degli atti. Resta
	 * un atto che non ha avuto una pubblicazione, oppure che ha una sola data
	 * di fine, scritta bene, di un giorno che esiste e non passato (lo spostamento
	 * di zero giorni rende vuoto un giorno che non esiste): una data
	 * scritta male, impossibile o doppia vale come scaduta, come per il
	 * meccanismo comune.
	 *
	 * @param string    $condizione     Condizione SQL.
	 * @param \WP_Query $interrogazione Interrogazione.
	 * @return string
	 */
	public static function da_posts_where( $condizione, $interrogazione ) {
		if ( ! $interrogazione instanceof \WP_Query || ! is_admin() || ! $interrogazione->is_main_query() || TIPO !== $interrogazione->get( 'post_type' ) || ! TipoAtto::tipo_nostro() ) {
			return $condizione;
		}

		$schermata = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( null === $schermata || 'edit' !== $schermata->base || self::li_vede( get_current_user_id() ) ) {
			return $condizione;
		}

		global $wpdb;

		$stati = implode( ', ', array_fill( 0, count( self::STATI ), '%s' ) );

		$in_corso = self::in_corso();

		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- i segnaposto sono contati sopra e in `in_corso()`, che non contiene valori.
		return $condizione . $wpdb->prepare( " AND ( {$wpdb->posts}.post_status NOT IN ( {$stati} ) OR " . $in_corso[0] . ' )', array_merge( self::STATI, $in_corso[1] ) );
		// phpcs:enable
	}

	/**
	 * La condizione SQL di un atto con la pubblicazione non finita, con i segnaposto e i loro valori.
	 *
	 * Una sola data di fine, scritta bene, di un giorno che esiste (lo
	 * spostamento di zero giorni rende vuoto un giorno che non esiste) e non
	 * passato. Una data scritta male, impossibile o doppia vale come scaduta,
	 * come per il meccanismo comune.
	 *
	 * @return array{0: string, 1: array<int, string>}
	 */
	private static function in_corso(): array {
		global $wpdb;

		$oggi   = Passaggi::ora()->setTimezone( wp_timezone() )->format( 'Y-m-d' );
		$chiave = conformita_core_chiave_fine_pubblicazione();

		return array(
			"( ( SELECT COUNT(*) FROM {$wpdb->postmeta} AS righe WHERE righe.post_id = {$wpdb->posts}.ID AND righe.meta_key = %s ) = 1"
			. " AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS fine WHERE fine.post_id = {$wpdb->posts}.ID AND fine.meta_key = %s"
			. " AND DATE_FORMAT( DATE_ADD( STR_TO_DATE( fine.meta_value, '%%Y-%%m-%%d' ), INTERVAL 0 DAY ), '%%Y-%%m-%%d' ) = fine.meta_value AND fine.meta_value >= %s ) )",
			array( $chiave, $chiave, $oggi ),
		);
	}

	/**
	 * Se la schermata corrente e' l'elenco degli atti, per chi non vede gli scaduti.
	 *
	 * @return bool
	 */
	private static function elenco_di_chi_redige(): bool {
		if ( ! is_admin() || ! TipoAtto::tipo_nostro() ) {
			return false;
		}

		$schermata = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return null !== $schermata && 'edit' === $schermata->base && TIPO === $schermata->post_type && ! self::li_vede( get_current_user_id() );
	}

	/**
	 * Quanti atti scaduti ci sono, per stato, eventualmente di un solo autore.
	 *
	 * Una lettura che non risponde da' nullo, e non un elenco vuoto: chi
	 * chiama non puo' scambiarla per "nessuno scaduto" e lasciare i numeri
	 * pieni, che conterebbero gli scaduti.
	 *
	 * @param int|null $autore Autore, nullo per tutti.
	 * @return array<string, int>|null
	 */
	private static function scaduti_per_stato( ?int $autore ): ?array {
		global $wpdb;

		$stati       = implode( ', ', array_fill( 0, count( self::STATI ), '%s' ) );
		$argomenti   = array_merge( array( TIPO ), self::STATI );
		$dell_autore = '';
		$in_corso    = self::in_corso();

		if ( null !== $autore ) {
			$dell_autore = ' AND post_author = %d';
			$argomenti[] = $autore;
		}

		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- i segnaposto sono contati sopra e in `in_corso()`; un conteggio dell'istante, che non si mette in memoria.
		$righe = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_status AS stato, COUNT(1) AS quanti FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ( {$stati} ){$dell_autore} AND NOT " . $in_corso[0] . ' GROUP BY post_status',
				array_merge( $argomenti, $in_corso[1] )
			),
			ARRAY_A
		);
		// phpcs:enable

		if ( ! is_array( $righe ) || '' !== $wpdb->last_error ) {
			return null;
		}

		$quanti = array();

		foreach ( $righe as $riga ) {
			$quanti[ (string) $riga['stato'] ] = (int) $riga['quanti'];
		}

		return $quanti;
	}

	/**
	 * Aggancio a `wp_count_posts`: i numeri accanto agli stati non contano gli scaduti per chi non li vede.
	 *
	 * Vale sull'elenco degli atti, per chi redige soltanto: l'elenco non
	 * mostra gli scaduti, e i numeri dicono quanti atti ci sono davvero.
	 * L'oggetto di WordPress, che puo' stare in memoria, non si tocca: se ne
	 * restituisce una copia. Se la lettura degli scaduti non risponde, gli
	 * stati che possono averne valgono zero: un numero mancante, non uno che
	 * conta gli scaduti.
	 *
	 * @param object $conteggi Numeri per stato.
	 * @param string $tipo     Tipo di contenuto.
	 * @return object
	 */
	public static function da_wp_count_posts( $conteggi, $tipo ) {
		if ( TIPO !== $tipo || ! is_object( $conteggi ) || ! self::elenco_di_chi_redige() ) {
			return $conteggi;
		}

		$copia   = clone $conteggi;
		$scaduti = self::scaduti_per_stato( null );

		if ( null === $scaduti ) {
			foreach ( self::STATI as $stato ) {
				$copia->$stato = 0;
			}

			return $copia;
		}

		foreach ( $scaduti as $stato => $quanti ) {
			if ( isset( $copia->$stato ) ) {
				$copia->$stato = max( 0, (int) $copia->$stato - $quanti );
			}
		}

		return $copia;
	}

	/**
	 * Aggancio alle voci in cima all'elenco degli atti: "Miei" non conta gli scaduti per chi non li vede.
	 *
	 * WordPress conta gli atti dell'utente con una lettura sua, senza filtri,
	 * e confronta quel numero con il totale gia' senza scaduti. Qui il numero
	 * si rifa' togliendo gli scaduti dello stesso autore, con la stessa regola
	 * di WordPress: la voce c'e' se l'utente ha atti e non sono tutti quelli
	 * dell'elenco. Se una delle due letture non risponde, la voce si toglie.
	 *
	 * @param array<string, string> $voci Voci per chiave.
	 * @return array<string, string>
	 */
	public static function da_views_edit( $voci ) {
		if ( ! is_array( $voci ) || ! self::elenco_di_chi_redige() ) {
			return $voci;
		}

		global $wpdb;

		$esclusi = get_post_stati( array( 'show_in_admin_all_list' => false ) );
		$utente  = get_current_user_id();
		$segni   = implode( ', ', array_fill( 0, count( $esclusi ), '%s' ) );
		$fuori   = array() === $esclusi ? '' : " AND post_status NOT IN ( {$segni} )";

		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- la stessa lettura che fa WordPress per questa voce; i segnaposto sono contati sopra.
		$miei = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$wpdb->posts} WHERE post_type = %s{$fuori} AND post_author = %d",
				array_merge( array( TIPO ), $esclusi, array( $utente ) )
			)
		);
		// phpcs:enable

		$errore  = null === $miei || '' !== $wpdb->last_error;
		$scaduti = self::scaduti_per_stato( $utente );

		if ( $errore || null === $scaduti ) {
			unset( $voci['mine'] );

			return $voci;
		}

		$miei = (int) $miei - array_sum( $scaduti );

		$conteggi = (array) wp_count_posts( TIPO, 'readable' );
		$totale   = array_sum( array_diff_key( $conteggi, array_flip( $esclusi ) ) );

		if ( $miei < 1 || $miei === $totale ) {
			unset( $voci['mine'] );

			return $voci;
		}

		$voce = sprintf(
			'<a href="%1$s"%2$s>%3$s</a>',
			esc_url(
				add_query_arg(
					array(
						'post_type' => TIPO,
						'author'    => $utente,
					),
					'edit.php'
				)
			),
			isset( $_GET['author'] ) && $utente === (int) $_GET['author'] ? ' class="current" aria-current="page"' : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo la voce evidenziata, come fa WordPress.
			/* translators: %s: numero degli atti. */
			sprintf( _nx( 'Mine <span class="count">(%s)</span>', 'Mine <span class="count">(%s)</span>', $miei, 'posts' ), number_format_i18n( $miei ) ) // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch, WordPress.WP.I18n.MissingArgDomain -- la stessa stringa di WordPress, tradotta da WordPress.
		);

		if ( isset( $voci['mine'] ) ) {
			$voci['mine'] = $voce;

			return $voci;
		}

		// Al suo posto, dopo "Tutti", dove WordPress la mette.
		$posto = array_search( 'all', array_keys( $voci ), true );
		$posto = false === $posto ? 0 : $posto + 1;

		return array_slice( $voci, 0, $posto, true ) + array( 'mine' => $voce ) + array_slice( $voci, $posto, null, true );
	}
}
