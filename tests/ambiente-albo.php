<?php
/**
 * Aiuti comuni alle prove che toccano registri condivisi.
 *
 * Tipi di contenuto, elenchi di voci e ruoli vivono in registri che durano
 * quanto il processo, e i ruoli durano anche piu' a lungo, perche' stanno in
 * un'opzione della banca dati che sopravvive alle esecuzioni precedenti della
 * suite. Una prova che parte da quello che ha lasciato la prova prima diventa
 * verde o rossa per un motivo che non c'entra con cio' che verifica.
 *
 * **Perche' l'azzeramento delle prove e' piu' forte di quello del componente.**
 * `Permessi::azzera()` chiede al meccanismo comune i nomi dei permessi derivati,
 * quindi funziona solo quando il tipo e' registrato: in apertura di prova non lo
 * e' ancora. Qui i permessi si riconoscono dalla forma del nome, e il ruolo
 * proprio si toglie sempre, anche senza marcatore, perche' la prova possiede
 * l'ambiente e non deve rispettare il ruolo di nessun altro.
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa\Tests;

/**
 * Azzeramento dell'ambiente condiviso e osservazioni ricorrenti.
 */
trait AmbienteAlbo {

	/**
	 * Riporta registri, ruoli e opzione allo stato di un sito pulito.
	 */
	protected function azzera_ambiente_albo(): void {
		\Conformita_Core_Tipi::azzera();
		\Conformita_Core_Sezioni::azzera();

		if ( class_exists( '\Conformita_Core_Compito_Scadenza' ) ) {
			\Conformita_Core_Compito_Scadenza::azzera();
		}

		\AlboPretorioPa\Avvio::azzera();
		\AlboPretorioPa\TipoAtto::azzera();
		\AlboPretorioPa\Storico::azzera();
		\AlboPretorioPa\Durate::azzera();
		\AlboPretorioPa\DatiAtto::azzera();
		\AlboPretorioPa\DocumentiAtto::azzera();
		\AlboPretorioPa\PaginaPubblica::azzera();
		\AlboPretorioPa\PaginaPubblica::azzera_richiesta();
		\AlboPretorioPa\PaginaPubblica::fissa_emettitore( null );

		foreach ( array( \AlboPretorioPa\TASSONOMIA_TIPO_ATTO, \AlboPretorioPa\TASSONOMIA_ORGANO ) as $elenco ) {
			if ( taxonomy_exists( $elenco ) ) {
				unregister_taxonomy( $elenco );
			}
		}

		foreach ( array( \AlboPretorioPa\TIPO, \AlboPretorioPa\TIPO_STORICO ) as $tipo ) {
			if ( post_type_exists( $tipo ) ) {
				unregister_post_type( $tipo );
			}
		}

		$GLOBALS['wp_roles'] = new \WP_Roles();

		foreach ( wp_roles()->role_objects as $oggetto ) {
			foreach ( array_keys( (array) $oggetto->capabilities ) as $permesso ) {
				if ( false !== strpos( (string) $permesso, \AlboPretorioPa\TIPO ) ) {
					$oggetto->remove_cap( (string) $permesso );
				}
			}

			if ( function_exists( 'conformita_core_capacita_registro' ) && $oggetto->has_cap( conformita_core_capacita_registro() ) ) {
				$oggetto->remove_cap( conformita_core_capacita_registro() );
			}
		}

		foreach ( array( \AlboPretorioPa\RUOLO, \AlboPretorioPa\RUOLO_REDATTORE ) as $ruolo ) {
			if ( null !== get_role( $ruolo ) ) {
				remove_role( $ruolo );
			}
		}

		\AlboPretorioPa\Permessi::azzera();

		delete_option( \AlboPretorioPa\OPZIONE_VERSIONE );
		delete_option( \AlboPretorioPa\Festivi::OPZIONE );
		delete_option( \AlboPretorioPa\DatiProcedimento::OPZIONE );
		delete_option( \AlboPretorioPa\AmministrazioniOspitate::OPZIONE );
		delete_option( \AlboPretorioPa\Storico::OPZIONE );
		delete_option( \AlboPretorioPa\ControlloCompito::OPZIONE );
		delete_option( \AlboPretorioPa\ControlloCompito::OPZIONE_INVIO );
		\AlboPretorioPa\PreparazioneBackup::cancella();
	}

	/**
	 * I permessi derivati dal tipo posseduti da qualche ruolo.
	 *
	 * Si cercano per forma e non per nome: il nome derivato lo conosce il
	 * meccanismo comune, e dove serve questa osservazione il tipo spesso non
	 * esiste, quindi chiederglielo darebbe errore.
	 *
	 * @return array<int, string>
	 */
	protected function permessi_dell_albo_sui_ruoli(): array {
		$trovati = array();

		foreach ( wp_roles()->role_objects as $oggetto ) {
			foreach ( array_keys( (array) $oggetto->capabilities ) as $permesso ) {
				if ( false !== strpos( (string) $permesso, \AlboPretorioPa\TIPO ) ) {
					$trovati[] = (string) $permesso;
				}
			}
		}

		return $trovati;
	}

	/**
	 * Esegue una richiesta pubblica come la eseguirebbe un sito vero.
	 *
	 * **Non basta `go_to()`**, e la differenza cambia l'esito. Quell'aiuto passa
	 * la stringa di interrogazione anche come variabili aggiuntive, cosa che
	 * WordPress in una richiesta vera non fa: `post_type` e' una variabile
	 * riservata, e le variabili riservate vengono rimesse **dopo** il controllo
	 * che scarta i tipi non interrogabili dal pubblico. Il risultato e' che
	 * l'indirizzo risponde nel laboratorio e non risponde sul sito, cioe' la
	 * prova osserverebbe una condizione che non esiste. Qui la richiesta si
	 * rifa' con una istanza pulita e nessuna variabile aggiuntiva, che e' come
	 * WordPress avvia una richiesta vera.
	 *
	 * @param string $indirizzo Indirizzo da richiedere.
	 */
	protected function richiesta_pubblica( string $indirizzo ): void {
		$this->go_to( $indirizzo );

		$GLOBALS['wp_the_query'] = new \WP_Query();
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
		$GLOBALS['wp']           = new \WP();
		$GLOBALS['wp']->main( '' );
	}

	/**
	 * Quello che la bacheca stampa fra gli avvisi.
	 *
	 * **Senza gli avvisi delle impostazioni da fare, salvo richiesta.** Su un
	 * sito di prova l'anno della numerazione e' sempre da aprire e le scelte sui
	 * giorni festivi, sui dati del procedimento e sul controllo del compito
	 * orario da fare, quindi quegli avvisi
	 * compaiono a ogni amministratore e renderebbero rossa ogni prova che
	 * osserva un altro avviso, per una ragione che non c'entra con cio' che
	 * verifica. Hanno le loro righe, A-67, A-164, A-165 e A-362, che li chiedono
	 * esplicitamente.
	 *
	 * @param bool $con_impostazioni Includi gli avvisi della numerazione, dei giorni festivi, dei dati del procedimento e del controllo del compito.
	 * @return string
	 */
	protected function avvisi_in_bacheca( bool $con_impostazioni = false ): string {
		$tolti = array();

		if ( ! $con_impostazioni ) {
			foreach ( array( \AlboPretorioPa\SchermataRepertorio::class, \AlboPretorioPa\SchermataFestivi::class, \AlboPretorioPa\SchermataDatiProcedimento::class, \AlboPretorioPa\ControlloCompito::class ) as $classe ) {
				$avviso   = array( $classe, 'avviso' );
				$priorita = has_action( 'admin_notices', $avviso );

				if ( false !== $priorita ) {
					remove_action( 'admin_notices', $avviso, (int) $priorita );
					$tolti[] = array( $avviso, (int) $priorita );
				}
			}
		}

		ob_start();
		do_action( 'admin_notices' );
		$stampato = (string) ob_get_clean();

		foreach ( $tolti as $tolto ) {
			add_action( 'admin_notices', $tolto[0], $tolto[1] );
		}

		return $stampato;
	}

	/**
	 * Esegue una scrittura scavalcando anche la barriera sotto WordPress.
	 *
	 * Serve alle prove che preparano un atto in una condizione che i passaggi
	 * dell'albo non producono, come farebbe chi scrive nella banca dati con
	 * uno strumento esterno al sito: la barriera guarda le istruzioni, i
	 * metadati e le voci, e qui si stacca per la sola scrittura della prova,
	 * insieme alla protezione dei documenti di un atto fermo.
	 *
	 * @param callable $scrittura Scrittura da eseguire.
	 * @return mixed Quello che la scrittura restituisce.
	 */
	protected function scavalca_barriera( callable $scrittura ) {
		$atto      = \AlboPretorioPa\ChiusuraPubblicazione::class;
		$documenti = \AlboPretorioPa\DocumentiFermi::class;
		$agganci   = array(
			array( $atto, 'query', 'da_query', PHP_INT_MAX, 1 ),
			array( $atto, 'add_post_metadata', 'da_add_post_metadata', PHP_INT_MAX, 4 ),
			array( $atto, 'update_post_metadata', 'da_update_post_metadata', PHP_INT_MAX, 4 ),
			array( $atto, 'delete_post_metadata', 'da_delete_post_metadata', PHP_INT_MAX, 5 ),
			array( $atto, 'update_post_metadata_by_mid', 'da_update_post_metadata_by_mid', PHP_INT_MAX, 4 ),
			array( $atto, 'delete_post_metadata_by_mid', 'da_delete_post_metadata_by_mid', PHP_INT_MAX, 2 ),
			array( $atto, 'add_term_relationship', 'da_voce_dell_atto', PHP_INT_MIN, 1 ),
			array( $atto, 'delete_term_relationships', 'da_voce_dell_atto', PHP_INT_MIN, 1 ),
			array( $atto, 'transition_post_status', 'da_transition_post_status', PHP_INT_MIN, 3 ),
			array( $atto, 'added_term_relationship', 'da_voce_aggiunta', PHP_INT_MIN, 2 ),
			array( $atto, 'deleted_term_relationships', 'da_voci_tolte', PHP_INT_MIN, 2 ),
			array( $atto, 'deleted_post_meta', 'da_metadati_tolti', PHP_INT_MIN, 1 ),
			array( $documenti, 'pre_delete_attachment', 'da_pre_delete_attachment', PHP_INT_MAX, 2 ),
			array( $documenti, 'pre_trash_post', 'da_pre_trash_post', PHP_INT_MAX, 2 ),
			array( $documenti, 'wp_insert_post_empty_content', 'da_wp_insert_post_empty_content', PHP_INT_MAX, 2 ),
			array( $documenti, 'wp_insert_attachment_data', 'da_dati_scritti', PHP_INT_MAX, 2 ),
			array( $documenti, 'wp_insert_post_data', 'da_dati_scritti', PHP_INT_MAX, 2 ),
			array( $documenti, 'query', 'da_query', PHP_INT_MAX, 1 ),
			array( $documenti, 'add_post_metadata', 'da_add_post_metadata', PHP_INT_MAX, 3 ),
			array( $documenti, 'update_post_metadata', 'da_update_post_metadata', PHP_INT_MAX, 3 ),
			array( $documenti, 'delete_post_metadata', 'da_delete_post_metadata', PHP_INT_MAX, 5 ),
			array( $documenti, 'update_post_metadata_by_mid', 'da_update_post_metadata_by_mid', PHP_INT_MAX, 4 ),
			array( $documenti, 'delete_post_metadata_by_mid', 'da_delete_post_metadata_by_mid', PHP_INT_MAX, 2 ),
		);
		$staccati  = array();

		foreach ( $agganci as $aggancio ) {
			if ( remove_filter( $aggancio[1], array( $aggancio[0], $aggancio[2] ), $aggancio[3] ) ) {
				$staccati[] = $aggancio;
			}
		}

		try {
			return $scrittura();
		} finally {
			foreach ( $staccati as $aggancio ) {
				add_filter( $aggancio[1], array( $aggancio[0], $aggancio[2] ), $aggancio[3], $aggancio[4] );
			}
		}
	}
}
