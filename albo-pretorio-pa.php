<?php
/**
 * Plugin Name:       Albo Pretorio
 * Plugin URI:        https://github.com/sitoalpasso/wp-albo-pretorio
 * Description:       Pubblicazione con effetto di pubblicità legale. Attua requisiti derivati dalla normativa applicabile ai soggetti dell'art. 2-bis del d.lgs. 33/2013.
 * Version:           0.8.0-alpha
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  conformita-core
 * Author:            sitoalpasso
 * Author URI:        https://github.com/sitoalpasso
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       albo-pretorio-pa
 * Domain Path:       /languages
 *
 * @package AlboPretorioPa
 */

declare( strict_types = 1 );

namespace AlboPretorioPa;

defined( 'ABSPATH' ) || exit;

/**
 * Versione del plugin.
 */
const VERSIONE = '0.8.0-alpha';

/**
 * Versione minima di WordPress dichiarata.
 */
const WP_MINIMA = '6.5';

/**
 * Versione minima di PHP dichiarata.
 */
const PHP_MINIMA = '8.1';

/**
 * Versione dell'interfaccia di conformita-core richiesta.
 *
 * L'intestazione `Requires Plugins` garantisce la presenza del componente
 * comune e non la sua versione, perché accetta slug e non vincoli di versione:
 * il vincolo di versione vive qui e si verifica a ogni avvio.
 */
const CORE_API_RICHIESTA = '1.18.0';

/**
 * Nome visibile del componente, come compare negli avvisi in amministrazione.
 */
const NOME = 'Albo Pretorio';

/**
 * Nome visibile del componente comune da cui questo dipende.
 *
 * Sta in una costante e non dentro il testo degli avvisi perché è un dato e non
 * una frase: gli avvisi lo ricevono come parametro, e le prove possono
 * verificare che l'avviso nomini il componente da installare senza dipendere da
 * come la frase è scritta.
 */
const CORE_NOME = 'Conformita Core';

/**
 * Identificativo della sezione dichiarata al meccanismo comune.
 *
 * Lettere minuscole, cifre e trattino basso: è l'insieme di caratteri che il
 * registro delle sezioni ammette.
 */
const SEZIONE = 'albo_pretorio';

/**
 * Politica di indicizzazione della sezione.
 *
 * Vietata, e non configurabile. La pubblicità legale ha una durata definita, e
 * un atto defisso che resta nell'indice di un motore di ricerca continua a
 * diffondere i dati che vi compaiono oltre il termine. Non è una preferenza di
 * chi installa il componente: è la ragione per cui la politica è dichiarata qui
 * e non letta da un'opzione.
 */
const INDICIZZAZIONE = 'vietata';

/**
 * Politica di scadenza della sezione.
 *
 * Irraggiungibile: alla scadenza il contenuto non è più consultabile da nessun
 * utente, non passa in un archivio consultabile. La politica opposta esiste nel
 * meccanismo comune e serve ad altri componenti.
 */
const SCADENZA = 'irraggiungibile';

/**
 * Identificativo del tipo di contenuto atto.
 *
 * Non `atto` e basta: da questo identificativo il meccanismo comune ricava i
 * nomi dei permessi, e un nome generico e' un nome che un altro componente puo'
 * avere gia' preso. In quel caso la registrazione verrebbe rifiutata e l'albo
 * resterebbe inerte su quel sito. L'indirizzo pubblico degli atti non viene da
 * qui: viene dal parametro di riscrittura, che resta libero.
 */
const TIPO = 'atto_albo';

/**
 * Identificativo della sezione dello storico pubblico (ALBO-36).
 *
 * Una sezione a se', con la stessa politica dell'albo, perche' lo storico non
 * riapre l'atto scaduto: mette a disposizione una copia oscurata, che e' un
 * contenuto distinto con una fine propria.
 */
const SEZIONE_STORICO = 'albo_pretorio_storico';

/**
 * Identificativo del tipo di contenuto della copia nello storico.
 */
const TIPO_STORICO = 'albo_storico';

/**
 * Elenco di voci dei tipi di atto.
 */
const TASSONOMIA_TIPO_ATTO = 'albo_tipo_atto';

/**
 * Elenco di voci degli organi che adottano gli atti.
 */
const TASSONOMIA_ORGANO = 'albo_organo';

/**
 * Nome del dato che porta la durata di un tipo di atto: giorni, origine ed
 * estremi insieme, in un solo valore.
 */
const META_DURATA = 'albo_pretorio_durata_tipo';

/**
 * Nome del dato della data di adozione dell'atto. Il trattino basso lo rende
 * protetto: non si scrive come campo personalizzato dalla schermata.
 */
const META_DATA_ADOZIONE = '_albo_pretorio_data_adozione';

/**
 * Nome del dato del numero proprio dell'atto, protetto come il precedente.
 */
const META_NUMERO_PROPRIO = '_albo_pretorio_numero_proprio';

/**
 * Nome del dato con l'identificativo del documento principale dell'atto,
 * protetto come i precedenti.
 */
const META_DOCUMENTO_PRINCIPALE = '_albo_pretorio_documento_principale';

/**
 * Nome del dato con l'elenco ordinato degli allegati ulteriori dell'atto.
 */
const META_ALLEGATI_ULTERIORI = '_albo_pretorio_allegati_ulteriori';

/**
 * Sul documento sostituito con la versione oscurata: il documento che ne ha
 * preso il posto (ALBO-12).
 */
const META_SOSTITUITO_DA = '_albo_pretorio_sostituito_da';

/**
 * Nome del dato con l'identificativo che l'atto importato aveva nel vecchio
 * albo: e' cio' che fa riconoscere un atto gia' importato a un rilancio.
 */
const META_ORIGINE_IMPORTAZIONE = '_albo_pretorio_origine_importazione';

/**
 * Tabella degli anni del repertorio, senza il prefisso delle tabelle del sito.
 */
const TABELLA_REPERTORIO_ANNI = 'albo_pretorio_repertorio_anni';

/**
 * Tabella delle assegnazioni del repertorio, senza il prefisso delle tabelle del sito.
 */
const TABELLA_REPERTORIO = 'albo_pretorio_repertorio';

/**
 * Ruolo proprio del componente, per chi pubblica gli atti.
 */
const RUOLO = 'albo_responsabile_pubblicazione';

/**
 * Secondo ruolo proprio del componente, per chi prepara gli atti senza pubblicarli.
 */
const RUOLO_REDATTORE = 'albo_redattore_atti';

/**
 * Permesso marcatore che rende riconoscibile il ruolo creato da questo componente.
 *
 * Serve a distinguere due situazioni che si assomigliano e non lo sono: un
 * ruolo creato da una versione precedente dell'albo, che va aggiornato, e un
 * ruolo omonimo di un altro componente, che non va adottato. Adottarlo
 * significherebbe consegnare i permessi dell'albo a chiunque possieda gia'
 * quel ruolo.
 *
 * Il riconoscimento non poggia sull'opzione della versione, e non e' un
 * dettaglio: cancellata quella sola opzione il componente deve ripararsi da
 * solo, e con un riconoscimento basato su di essa scambierebbe il proprio ruolo
 * per estraneo proprio nel momento in cui deve rimetterlo a posto.
 */
const RUOLO_MARCATORE = 'albo_pretorio_ruolo_del_componente';

/**
 * Opzione che ricorda quale versione del componente e' installata su questo sito.
 *
 * E' il primo dato che il componente scrive nella banca dati, ed e' la
 * sentinella dell'installazione: finche' il valore memorizzato e' diverso da
 * quello del codice, il lavoro di installazione va rifatto.
 */
const OPZIONE_VERSIONE = 'albo_pretorio_pa_versione';

/**
 * Percorso del file principale del plugin.
 */
const FILE_PRINCIPALE = __FILE__;

require_once __DIR__ . '/includes/class-avvio.php';
require_once __DIR__ . '/includes/class-permessi.php';
require_once __DIR__ . '/includes/class-tipo-atto.php';
require_once __DIR__ . '/includes/class-durate.php';
require_once __DIR__ . '/includes/class-dati-atto.php';
require_once __DIR__ . '/includes/class-dati-procedimento.php';
require_once __DIR__ . '/includes/class-schermata-dati-procedimento.php';
require_once __DIR__ . '/includes/class-amministrazioni-ospitate.php';
require_once __DIR__ . '/includes/class-schermata-amministrazioni-ospitate.php';
require_once __DIR__ . '/includes/class-scheda-atto.php';
require_once __DIR__ . '/includes/class-file-firmati.php';
require_once __DIR__ . '/includes/class-documenti-atto.php';
require_once __DIR__ . '/includes/class-scaduti-riservati.php';
require_once __DIR__ . '/includes/class-indizi-accessibilita.php';
require_once __DIR__ . '/includes/class-scheda-documenti.php';
require_once __DIR__ . '/includes/class-nome-scaricato.php';
require_once __DIR__ . '/includes/class-repertorio.php';
require_once __DIR__ . '/includes/class-schermata-repertorio.php';
require_once __DIR__ . '/includes/class-installazione.php';
require_once __DIR__ . '/includes/class-rifiuti.php';
require_once __DIR__ . '/includes/class-lettura.php';
require_once __DIR__ . '/includes/class-lucchetti.php';
require_once __DIR__ . '/includes/class-chiusura-pubblicazione.php';
require_once __DIR__ . '/includes/class-documenti-fermi.php';
require_once __DIR__ . '/includes/class-passaggi.php';
require_once __DIR__ . '/includes/class-riquadro-passaggi.php';
require_once __DIR__ . '/includes/class-proroga.php';
require_once __DIR__ . '/includes/class-schermata-proroga.php';
require_once __DIR__ . '/includes/class-festivi.php';
require_once __DIR__ . '/includes/class-schermata-festivi.php';
require_once __DIR__ . '/includes/class-controllo-compito.php';
require_once __DIR__ . '/includes/class-schermata-controllo-compito.php';
require_once __DIR__ . '/includes/class-schermata-scaduti.php';
require_once __DIR__ . '/includes/class-esportazione.php';
require_once __DIR__ . '/includes/class-schermata-esportazione.php';
require_once __DIR__ . '/includes/class-storico.php';
require_once __DIR__ . '/includes/class-copie-storico.php';
require_once __DIR__ . '/includes/class-schermata-storico.php';
require_once __DIR__ . '/includes/class-schermata-copie.php';
require_once __DIR__ . '/includes/class-lettore-backup.php';
require_once __DIR__ . '/includes/class-preparazione-backup.php';
require_once __DIR__ . '/includes/class-sorgente-sito.php';
require_once __DIR__ . '/includes/class-analisi-importazione.php';
require_once __DIR__ . '/includes/class-importazione.php';
require_once __DIR__ . '/includes/class-schermata-importazione.php';
require_once __DIR__ . '/includes/class-pagina-pubblica.php';
require_once __DIR__ . '/includes/class-vista-pubblica.php';
require_once __DIR__ . '/includes/class-pagina-storico.php';
require_once __DIR__ . '/includes/class-vista-storico.php';
require_once __DIR__ . '/includes/funzioni-api.php';

/*
 * L'avvio si aggancia e non si esegue. Al caricamento di questo file il
 * meccanismo comune può non essere ancora caricato: WordPress carica i
 * componenti in ordine alfabetico di cartella, e `albo-pretorio-pa` viene prima
 * di `conformita-core`. Una chiamata qui sarebbe un errore grave sul sito vero,
 * non una diagnosi. A `plugins_loaded` tutti i componenti attivi sono caricati.
 */
add_action( 'plugins_loaded', array( Avvio::class, 'da_plugins_loaded' ) );

/*
 * I tipi di contenuto si registrano su `init`, non prima. L'installazione viene
 * dopo, perche' i nomi dei permessi si ricavano dal tipo e il tipo deve gia'
 * esistere.
 */
add_action( 'init', array( TipoAtto::class, 'da_init' ) );
add_action( 'init', array( Storico::class, 'da_init' ) );
add_action( 'init', array( Durate::class, 'da_init' ), 11 );
add_action( 'init', array( DatiAtto::class, 'da_init' ), 11 );
add_action( 'init', array( DocumentiAtto::class, 'da_init' ), 11 );
add_action( 'init', array( Installazione::class, 'da_init' ), 20 );

add_action( 'admin_notices', array( Permessi::class, 'mostra_avviso' ) );
add_action( 'admin_notices', array( Rifiuti::class, 'mostra' ) );
add_filter( 'redirect_post_location', array( Rifiuti::class, 'segna_indirizzo_di_ritorno' ), 10, 2 );

/*
 * La durata di ciascun tipo di atto si configura dalla schermata dei tipi, e
 * l'elenco dei tipi mostra lo stato vero di ciascuna.
 */
add_action( TASSONOMIA_TIPO_ATTO . '_add_form_fields', array( Durate::class, 'campi_nuovo' ) );
add_action( TASSONOMIA_TIPO_ATTO . '_edit_form_fields', array( Durate::class, 'campi_modifica' ) );
add_action( 'created_' . TASSONOMIA_TIPO_ATTO, array( Durate::class, 'da_salvataggio' ) );
add_action( 'edited_' . TASSONOMIA_TIPO_ATTO, array( Durate::class, 'da_salvataggio' ) );
add_filter( 'manage_edit-' . TASSONOMIA_TIPO_ATTO . '_columns', array( Durate::class, 'colonne' ) );
add_filter( 'manage_' . TASSONOMIA_TIPO_ATTO . '_custom_column', array( Durate::class, 'colonna' ), 10, 3 );
add_action( 'admin_notices', array( Durate::class, 'mostra_rifiuto' ) );

/*
 * La numerazione ha una schermata sua, sotto il menu degli atti, dove chi
 * pubblica dichiara la partenza nel primo anno d'uso. Finche' l'anno non numera,
 * un avviso in bacheca lo dice.
 */
add_action( 'admin_menu', array( SchermataRepertorio::class, 'menu' ) );
add_action( 'admin_post_' . SchermataRepertorio::AZIONE, array( SchermataRepertorio::class, 'da_invio' ) );
add_action( 'admin_notices', array( SchermataRepertorio::class, 'avviso' ) );
add_action( 'admin_menu', array( SchermataProroga::class, 'menu' ) );
add_action( 'admin_post_' . SchermataProroga::AZIONE, array( SchermataProroga::class, 'da_invio' ) );
add_action( 'admin_menu', array( SchermataFestivi::class, 'menu' ) );
add_action( 'admin_post_' . SchermataFestivi::AZIONE, array( SchermataFestivi::class, 'da_invio' ) );
add_action( 'admin_notices', array( SchermataFestivi::class, 'avviso' ) );

/*
 * Il controllo del compito orario (ALBO-19): a ogni richiesta, compresa
 * quella del cron di sistema, si guarda il battito del compito alla scadenza,
 * e oltre la soglia parte il messaggio. La schermata sceglie soglia e
 * destinatari; finche' mancano, un avviso in bacheca lo dice.
 */
add_action( 'init', array( ControlloCompito::class, 'da_richiesta' ), 99 );
add_action( 'admin_notices', array( ControlloCompito::class, 'avviso' ) );
add_action( 'admin_menu', array( SchermataControlloCompito::class, 'menu' ) );
add_action( 'admin_post_' . SchermataControlloCompito::AZIONE, array( SchermataControlloCompito::class, 'da_invio' ) );
add_action( 'admin_menu', array( SchermataDatiProcedimento::class, 'menu' ) );
add_action( 'admin_menu', array( SchermataScaduti::class, 'menu' ) );
add_action( 'admin_menu', array( SchermataEsportazione::class, 'menu' ) );
add_action( 'admin_post_' . SchermataEsportazione::AZIONE, array( SchermataEsportazione::class, 'da_invio' ) );
add_action( 'admin_menu', array( SchermataImportazione::class, 'menu' ) );
add_action( 'admin_post_' . SchermataDatiProcedimento::AZIONE, array( SchermataDatiProcedimento::class, 'da_invio' ) );
add_action( 'admin_notices', array( SchermataDatiProcedimento::class, 'avviso' ) );
add_action( 'admin_menu', array( SchermataAmministrazioniOspitate::class, 'menu' ) );
add_action( 'admin_post_' . SchermataAmministrazioniOspitate::AZIONE, array( SchermataAmministrazioniOspitate::class, 'da_invio' ) );

/*
 * Lo storico pubblico ha una schermata sua, dove l'amministrazione lo accende
 * e dichiara gli anni; finche' non sceglie, lo storico e' spento.
 */
add_action( 'admin_menu', array( SchermataStorico::class, 'menu' ) );
add_action( 'admin_post_' . SchermataStorico::AZIONE, array( SchermataStorico::class, 'da_invio' ) );
add_action( 'admin_post_' . SchermataCopie::AZIONE_METTI, array( SchermataCopie::class, 'da_metti' ) );
add_action( 'admin_post_' . SchermataCopie::AZIONE_TOGLI, array( SchermataCopie::class, 'da_togli' ) );
add_action( 'admin_notices', array( Storico::class, 'mostra_avviso' ) );

/*
 * I dati dell'atto si compilano nel riquadro della schermata dell'atto. Una
 * voce nuova dei due elenchi la crea solo chi li governa, anche quando arriva
 * con il salvataggio di un atto.
 */
add_action( 'add_meta_boxes_' . TIPO, array( SchedaAtto::class, 'riquadro' ) );
add_action( 'save_post_' . TIPO, array( SchedaAtto::class, 'da_salvataggio' ), 10, 2 );
add_action( 'admin_notices', array( SchedaAtto::class, 'mostra_rifiuto' ) );
add_action( 'wp_insert_post', array( SchedaAtto::class, 'da_fine_scrittura' ), PHP_INT_MAX );
add_filter( 'pre_insert_term', array( DatiAtto::class, 'da_pre_insert_term' ), 10, 2 );

/*
 * I documenti dell'atto si caricano dal loro riquadro, con l'invio della
 * schermata dell'atto. Si governano con i permessi dell'atto, non compaiono
 * nella libreria dei media e se ne vanno con l'atto mai pubblicato che li
 * porta.
 */
add_action( 'add_meta_boxes_' . TIPO, array( SchedaDocumenti::class, 'riquadro' ) );
add_action( 'post_edit_form_tag', array( SchedaDocumenti::class, 'modulo' ) );
add_action( 'save_post_' . TIPO, array( SchedaDocumenti::class, 'da_salvataggio' ), 10, 2 );
add_action( 'admin_notices', array( SchedaDocumenti::class, 'mostra_rifiuto' ) );
add_action( 'wp_insert_post', array( SchedaDocumenti::class, 'da_fine_scrittura' ), PHP_INT_MAX );
add_filter( 'map_meta_cap', array( DocumentiAtto::class, 'da_map_meta_cap' ), 10, 4 );
add_filter( 'ajax_query_attachments_args', array( DocumentiAtto::class, 'da_ajax_query_attachments_args' ) );
add_action( 'pre_get_posts', array( DocumentiAtto::class, 'da_pre_get_posts' ) );
add_filter( 'posts_where', array( DocumentiAtto::class, 'da_posts_where' ), 10, 2 );
add_action( 'before_delete_post', array( DocumentiAtto::class, 'da_before_delete_post' ), 10, 2 );
add_action( 'admin_post_conformita_core_allegato', array( DocumentiAtto::class, 'da_admin_post_allegato' ), 1 );

/*
 * Un atto scaduto si consulta con il permesso apposito: chi redige soltanto
 * non lo apre e non lo trova nell'elenco degli atti (ALBO-34).
 */
add_filter( 'map_meta_cap', array( ScadutiRiservati::class, 'da_map_meta_cap' ), 10, 4 );
add_filter( 'posts_where', array( ScadutiRiservati::class, 'da_posts_where' ), 10, 2 );
add_filter( 'wp_count_posts', array( ScadutiRiservati::class, 'da_wp_count_posts' ), 10, 2 );
add_filter( 'views_edit-' . TIPO, array( ScadutiRiservati::class, 'da_views_edit' ) );

/*
 * I due passaggi che partono dalla verifica hanno un riquadro nella schermata
 * dell'atto. Il suo invio si intercetta prima del salvataggio di WordPress, che
 * su un atto in verifica verrebbe comunque fermato.
 */
add_action( 'add_meta_boxes_' . TIPO, array( RiquadroPassaggi::class, 'riquadro' ) );
add_action( 'admin_action_editpost', array( RiquadroPassaggi::class, 'da_editpost' ) );
add_action( 'admin_notices', array( RiquadroPassaggi::class, 'mostra_esito' ) );
add_action( 'post_submitbox_misc_actions', array( RiquadroPassaggi::class, 'avviso_invio' ) );

/*
 * Lo sbarramento si aggancia al caricamento e non all'avvio riuscito: deve
 * valere anche quando il resto del componente e' inerte, perche' una fase in
 * cui la pubblicazione e' concessa non deve esistere in nessuna condizione.
 */
ChiusuraPubblicazione::aggancia();

/*
 * I documenti di un atto fermo restano quelli pubblicati, per la stessa
 * ragione: anche a componente inerte.
 */
DocumentiFermi::aggancia();

/*
 * La pagina pubblica: il codice breve e le regole della pagina che lo contiene.
 * Si aggancia sempre: con il componente inerte il codice breve non disegna
 * niente e il tipo non esiste, quindi nessuna regola ha qualcosa da fare.
 */
PaginaPubblica::aggancia();
PaginaStorico::aggancia();
