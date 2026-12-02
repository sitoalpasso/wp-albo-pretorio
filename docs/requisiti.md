# Requisiti: cosa deve fare l'albo pretorio

Questo documento spiega in linguaggio semplice cosa il plugin deve fare e perché. Ogni
requisito ha un identificativo (ALBO-01 fino ad ALBO-36): è lo stesso usato nei test, nei
commit e nelle discussioni, così si può sempre risalire dal codice al motivo per cui
esiste. In fondo c'è il **catalogo corrente dei requisiti**, con le fonti normative e le
decisioni aperte marcate esplicitamente. Non è una specifica completa e non lo sarà finché
ALBO-07 resta da confermare.

## L'idea in dieci righe

L'albo pretorio online è la bacheca ufficiale di un ente pubblico: gli atti (delibere,
determinazioni, ordinanze, avvisi) vi restano esposti per un periodo stabilito, e quella
esposizione produce effetti legali. Dal 2010 la pubblicazione sul sito ha sostituito la
bacheca fisica (legge 69/2009, art. 32).

Il punto che decide tutto il progetto: **il rischio principale non è pubblicare male, è
non smettere di pubblicare**. Gli atti contengono spesso dati personali, e la legge ne
autorizza l'esposizione solo per il periodo previsto. Due provvedimenti del Garante
privacy del marzo 2026 (doc. web 10240362 e 10246037) hanno sanzionato esattamente
questo: atti rimasti online per oltre diciotto mesi e atti che rivelavano dati sulla
salute. Quindi l'albo è prima di tutto **un sistema a scadenza**: ogni atto ha una data
di fine e, arrivata quella data, deve sparire dalla vista pubblica da solo, anche se
nessuno se ne ricorda, anche se il sito non riceve visite.

## I requisiti, a gruppi

### L'atto e i suoi campi (ALBO-01, ALBO-02)

Un atto non è un PDF buttato in una pagina: è una scheda con i suoi dati (tipo, oggetto,
organo che l'ha adottato, data di adozione, data di inizio e di fine pubblicazione) più il
**documento principale**, che è uno e uno solo, e gli **allegati ulteriori**, che sono
facoltativi e possono non esserci affatto (ALBO-01). Delle due date nessuna si
sceglie: le scrive il sistema nel momento in cui l'atto diventa pubblico, l'inizio come
istante della pubblicazione e la fine come inizio più durata applicabile (ALBO-27). Ciò che
chi compila fornisce, quando gli è consentito, è una durata, non una data.

**Salvare e pubblicare sono due momenti diversi, e il requisito vale sul secondo.** Una
bozza si salva anche incompleta: è così che si lavora a un atto prima di avere tutti i
pezzi, e un sistema che pretende tutto al primo salvataggio costringe a inventare
segnaposto. È il **passaggio a pubblicato** che pretende ogni dato necessario, e lì il
controllo è campo per campo. Il numero di repertorio non è fra i dati che si chiedono a chi
compila: lo assegna il sistema alla prima pubblicazione (ALBO-08), quindi pretenderlo prima
del salvataggio sarebbe una richiesta impossibile da soddisfare.

**La data di fine è obbligatoria per pubblicare** e non esiste l'atto pubblicato "per
sempre" (ALBO-02), perché è il caso sanzionato dal Garante. Obbligatoria vuol dire
calcolabile: un atto per cui il sistema non può scrivere una fine, perché il tipo non ha
una durata e l'atto non ne porta una propria, non si pubblica, e fornire una data a mano non
supplisce. In bozza la fine non esiste ancora, perché una bozza non è esposta a nessuno e
l'inizio da cui la fine si calcola non è ancora scritto.

### La scadenza, su tre strati (ALBO-03, ALBO-18, ALBO-19, ALBO-20, ALBO-21)

La defissione (la rimozione dell'atto scaduto dalla vista pubblica) non può dipendere da
una sola cosa che potrebbe non accadere. Per questo lavora su tre strati:

1. **Un orologio vero** (ALBO-03): un cron di sistema, esterno a WordPress, esegue ogni
   giorno il lavoro pesante. Il cron interno di WordPress non basta, perché parte solo
   quando qualcuno visita il sito: di notte o nei giorni senza traffico non farebbe
   nulla, ed è esattamente lo scenario sanzionato.
2. **Un filtro alla lettura** (ALBO-18): la scadenza è una condizione controllata a ogni
   richiesta, su ogni percorso con cui il pubblico può raggiungere un atto (pagina,
   elenco, ricerca, feed, sitemap, API REST, download dell'allegato). Anche se il cron
   non girasse mai, l'atto scaduto risulta comunque irraggiungibile. È lo strato che non
   può "non partire", perché non è un evento: è una condizione.
3. **Un battito di controllo** (ALBO-19): ogni esecuzione riuscita del cron lascia un
   timestamp; se il timestamp invecchia oltre soglia, il responsabile riceve un avviso.
   Un cron fermo, altrimenti, non lo scopre nessuno.

Completano il gruppo: nessuna cache deve continuare a servire la pagina di un atto
defisso (ALBO-20), e la scadenza si calcola sull'ora civile italiana con il fuso del
sito, mai sull'ora del server (ALBO-21), perché un cron impostato in UTC girerebbe due
ore avanti o indietro rispetto all'ora legale.

### Sparire davvero (ALBO-05, ALBO-06)

Alla scadenza **l'indirizzo pubblico dell'atto smette di rispondere, per chiunque**, perche'
l'albo dichiara al meccanismo comune la politica `irraggiungibile`. Non e' la politica
`archivio`, che l'albo non usa. Se l'atto va conservato, lo si consulta dall'amministrazione
e in futuro da un archivio riservato: e' una schermata di amministrazione e **non fa tornare
a rispondere quell'indirizzo**. Il testo che segue descrive quell'archivio ad
accesso controllato, non in una pagina pubblica meno visibile (ALBO-05). **Nessuna impostazione
lo cambia** (decisione dell'8 ottobre 2026): non c'è un periodo in cui lo scaduto resti
consultabile fra gli "storici", e la regola vale anche per gli atti portati da un albo
precedente, che entrano con le loro date e, se la fine è passata, non sono mai visibili. Chi
apre l'indirizzo di un atto scaduto trova la pagina "non trovata" del sito, la stessa di un
indirizzo mai esistito, e non un avviso "non più in pubblicazione", che confermerebbe che
l'atto c'è stato (decisione del 17 ottobre 2026). Lo storico pubblico di ALBO-36 non cambia questa regola:
non riapre l'atto scaduto, mette a disposizione una sua copia oscurata, che è un altro
contenuto con un'altra fine. Gli scaduti si consultano da una schermata
dell'amministrazione, "Atti scaduti", aperta da un **permesso apposito** che il meccanismo
comune crea per il tipo e l'albo dà all'amministratore e al proprio ruolo; agli altri ruoli lo
dà l'amministrazione. Chi lo ha soltanto consulta: elenco, dati del registro, documenti, senza
preparare, pubblicare o modificare niente, e sul sito pubblico vede quello che vede chiunque
(ALBO-34, decisione del 17 ottobre 2026). E finché è
pubblicato, le sue pagine dicono ai motori di ricerca di non indicizzarlo: meta
`noindex`, esclusione dalla sitemap (ALBO-06). Attenzione: è la regola **opposta** a
quella dell'amministrazione trasparente, dove l'indicizzazione è obbligatoria. Per
questo la politica di indicizzazione è un parametro dichiarato, mai un default.

### Il registro non si tocca (ALBO-08, ALBO-09, ALBO-10)

> **Il referto è ancora un'ipotesi, il repertorio no.** ALBO-07 (referto) poggia sulla
> prassi della pubblicità legale, che non è una fonte: è una **scelta operativa da
> confermare** contro il regolamento dell'amministrazione, e finché non è confermata quello
> che se ne dice descrive come lo faremmo, non che lo faremo. ALBO-08 (repertorio) poggia
> sulla stessa prassi, ed è stato promosso a **scelta di prodotto** il 2026-09-23: il
> componente lo adotta, senza pretendere che una fonte lo imponga.


- Il **numero di repertorio** è progressivo per anno (per esempio 123/2026), lo assegna il
  sistema al primo passaggio in pubblicazione e non si modifica a mano (ALBO-08). Le
  garanzie sono quattro: **unico**, **progressivo**, assegnato **una sola volta**, **mai
  riutilizzato**. L'atto annullato conserva il suo numero, con stato e motivo.
  **L'assenza assoluta di buchi non è fra le garanzie.** Il motivo è concreto: una sequenza
  senza buchi obbliga a tenere il contatore dentro la stessa transazione della
  pubblicazione, e ogni operazione che fallisce a metà o va in conflitto con un'altra deve
  restituire il numero invece di bruciarlo. È fattibile, costa in complicazione, e si
  costruisce se un regolamento lo chiede.
- **Il numero di partenza lo dichiara l'amministrazione** (decisione del 2026-09-23). Chi
  installa il componente a metà anno ha già un registro, tenuto altrove, arrivato a un certo
  numero: se è arrivato a 121, il primo atto pubblicato qui deve prendere il 122, non l'1.
  Per questo, nel **primo anno d'uso**, il componente non assegna nessun numero finché chi
  pubblica non ha dichiarato l'ultimo numero già usato quell'anno, zero se non ce n'è
  nessuno. Un valore predefinito non c'è: partire da 1 in silenzio produrrebbe due atti con
  lo stesso numero, uno nel registro precedente e uno qui. La dichiarazione si corregge finché
  nessun numero di quell'anno è stato assegnato, e dopo non si tocca più, da nessuno. Negli
  anni successivi la numerazione riparte da 1 da sola: il registro dell'anno prima lo
  teneva già il componente, e ricominciare da 1 è la regola della numerazione annuale, non
  un valore scelto al posto dell'amministrazione.
- Un atto pubblicato è **immodificabile**: una rettifica è un atto nuovo che rinvia al
  precedente, mai una correzione silenziosa (ALBO-09). La cancellazione di un atto
  pubblicato è vietata per tutti, amministratore compreso. **Esiste una sola eccezione**,
  decisa il 2026-09-22 e descritta in ALBO-12: la sostituzione di un allegato con la sua
  versione oscurata, che toglie informazione e non ne aggiunge, non fa ripartire il termine
  e non cambia il numero di repertorio. Che il termine non riparta è una scelta di prodotto,
  non una conseguenza dei testi, che su questo punto tacciono. Serve a un caso che la norma
  non lascia aperto, cioè un atto già esposto che diffonde dati che non potevano essere
  diffusi.
- Ogni operazione rilevante finisce nel **log**: chi ha pubblicato, quando, chi ha
  disposto una defissione anticipata e perché (ALBO-10).

### Privacy prima di pubblicare (ALBO-11, ALBO-12)

Prima della pubblicazione il flusso impone un **controllo sui dati personali**
(ALBO-11): una schermata che elenca i casi tipici in cui un atto rivela dati delicati
senza nominarli (richiami a norme sul collocamento mirato delle persone con disabilità,
congedi per assistenza, graduatorie con punteggi sociali, provvedimenti disciplinari,
redditi e ISEE) e chiede una conferma esplicita. Non è una casella da spuntare di
fretta: senza conferma la pubblicazione non si conclude. Il sistema permette inoltre di
pubblicare una **versione oscurata** dell'atto tenendo l'originale integro fuori dalla
vista pubblica (ALBO-12). La valutazione su cosa pubblicare resta dell'ente: il plugin
fornisce il passaggio obbligato, non la decisione.

**Quando l'oscuramento arriva tardi.** Il caso in cui un atto è già esposto e diffonde dati
che non potevano essere diffusi non si risolve né lasciandolo lì né togliendolo: l'art.
2-septies comma 8 del d.lgs. 196/2003 vieta in modo assoluto la diffusione dei dati
genetici, biometrici e relativi alla salute, ma l'obbligo di pubblicare quell'atto non
sparisce per questo, e toglierlo per ripubblicarlo corretto farebbe ripartire il termine e
cambiare il numero di repertorio, cioè guasterebbe un adempimento per rimediare a un altro.
La strada decisa il 2026-09-22 è quindi la **sostituzione dell'allegato con la sua versione
oscurata**, a termine che continua a correre: è l'unica eccezione all'immodificabilità di
ALBO-09, vale solo per oscurare e non per cambiare il contenuto, ed è registrata con le
impronte di tutte e due le versioni.

Di questa strada una metà viene dai testi e l'altra no, e la distinzione va tenuta. Dai testi
viene che la diffusione vietata deve cessare. Che il periodo di pubblicazione continui a
correre dopo l'oscuramento **non lo dice nessuna fonte**: le fonti su questo tacciono, e il
componente sceglie la lettura che non guasta l'adempimento, cioè lasciare correre il termine
già fissato. È quindi una scelta di prodotto, registrata come tale, e un'amministrazione che
leggesse diversamente prende la propria determinazione e la fa registrare: il sistema non
decide da sé che il termine è compiuto.

Va detto con chiarezza che cosa il componente può garantire di questa regola e che cosa no.
**Può** pretendere che la sostituzione sia dichiarata come oscuramento e non come modifica,
rifiutare ogni altra causa, conservare l'impronta del file uscente e di quello entrante,
registrare chi l'ha disposta e quando, lasciare intatti repertorio e date, e far sì che il
referto dica quale file era esposto in quale periodo. **Non può** verificare che il file
entrante sia davvero la versione oscurata di quello uscente: due PDF diversi restano due
PDF diversi anche per il computer più attento. Quella responsabilità è di chi dispone la
sostituzione, ed è la ragione per cui l'operazione è tracciata invece che impedita.

### Accessibilità (ALBO-13, ALBO-14, ALBO-28)

I PDF pubblicati devono essere leggibili dalle tecnologie assistive: al caricamento il
sistema esamina il file e avvisa se sembra una scansione o manca di struttura (ALBO-13);
l'avviso è dichiarato come indizio, la pubblicazione resta possibile. Ed è vietata ogni
misura anti copia che renda l'atto illeggibile a chi usa un lettore di schermo
(ALBO-14).

Una precisazione su chi risponde di che cosa. L'obbligo di accessibilità grava
sull'amministrazione che pubblica, non sul programma: che il componente se ne faccia carico
sulle pagine che genera è una scelta di prodotto, non una conseguenza della norma. E che una
pubblicazione non accessibile sia per ciò solo invalida non lo dice nessun testo: è una
responsabilità che pesa sulla valutazione di chi dirige, non un vizio dell'atto.

**Le pagine che il componente genera sono accessibili da sole** (ALBO-28, decisione del
2026-09-23). L'elenco degli atti, la scheda del singolo atto e la ricerca con i suoi filtri
rispettano i requisiti di accessibilità con i soli mezzi del componente, **qualunque tema
usi il sito**, e il componente non chiede niente al tema: né stili, né classi, né
collegamenti per saltare al contenuto. La ragione è di prodotto: un componente che si
consegna a sé stante non può far dipendere un obbligo dell'amministrazione dal lavoro di chi
cura il sito. Due limiti, dichiarati invece che nascosti. Un tema può sovrascrivere dall'esterno
gli stili del componente, e il componente risponde di quello che produce, non di quello che
altri vi cambiano sopra. E i documenti allegati restano dell'ente: su quelli ALBO-13 avvisa
e non corregge.

### Il resto (ALBO-04, ALBO-07, ALBO-15, ALBO-16, ALBO-17)

- **Durate configurabili per tipo di atto, senza default** (ALBO-04): i quindici giorni
  dell'art. 124 del TUEL valgono per le deliberazioni di comuni e province, non per
  tutti gli enti e non per tutti gli atti. Nel codice non esiste la costante 15: ogni
  tipo di atto ha la sua durata in configurazione, e un tipo senza durata non si
  pubblica. Ogni durata configurata dichiara inoltre **da dove viene**, se da una norma
  o da una scelta dell'amministrazione, e la dichiarazione è obbligatoria quanto il
  numero di giorni: è ciò che permette al componente di sapere quale delle due regole
  ha davanti, perché una durata prescritta da una norma non si accorcia, mentre una che
  l'amministrazione si è data è un massimale che va valutato caso per caso sul singolo
  atto. Quando l'origine è una norma, la configurazione ne porta gli estremi, così che
  la scelta sia verificabile da chi legge e non solo dichiarata. La valutazione sul
  singolo atto si esprime come **durata propria dell'atto**, in giorni, più breve di
  quella del tipo e con motivazione registrata: non come una data, perché la data di fine
  la scrive il sistema alla pubblicazione (ALBO-27). La scrive solo chi possiede il
  permesso di pubblicare, solo in bozza, e alla pubblicazione si riverifica contro la
  configurazione di quel momento; il contratto completo è in `dati.md`. Che una durata
  più lunga di quella configurata non sia ammessa in nessuno dei due casi è una scelta di
  prodotto: la fonte chiede di non superare il periodo necessario valutato sul caso
  concreto, e non dice che il numero configurato per tipo sia un tetto; il tetto lo decide
  il componente.
- **Referto di pubblicazione** (ALBO-07), *da confermare come sopra*: alla defissione il sistema scatta una
  fotografia immutabile (numero, date effettive, impronta del file, chi ha pubblicato)
  che attesta cosa è stato esposto e quando. Si congela, non si rigenera. Dopo una
  defissione anticipata la fotografia dice anche se l'amministrazione ha dichiarato che
  cosa la rimozione comporti per l'adempimento; se lo dichiara dopo, la dichiarazione si
  aggiunge come appendice congelata a sé, con chi e quando, e non riscrive la fotografia.
- **Separazione dalla trasparenza** (ALBO-15): quando lo stesso documento serve anche alla
  trasparenza, si carica una copia per sezione, ciascuna con il suo ciclo di vita. Defisso o
  scaduto l'atto, la copia dell'albo non è più raggiungibile, e quella della trasparenza resta
  finché la trasparenza la espone (decisione del 31 ottobre 2026, che sostituisce il file
  condiviso: un file solo avrebbe chiesto eccezioni ai blocchi dell'albo sui documenti degli
  atti fermi e scaduti). Il costo: per oscurare il documento in tutte e due le sezioni si
  oscurano tutte e due le copie.
- **Ricerca e filtri** (ALBO-16) per tipo, organo, date e testo, usabili da tastiera. Stanno
  sulla **pagina pubblica dell'albo**, che è una pagina del sito in cui l'amministrazione
  scrive il codice breve `[albo_pretorio]`, senza nessuna impostazione: elenco degli atti in
  pubblicazione, scheda di ciascuno con i documenti, ricerca. Solo lì il codice breve
  disegna qualcosa, e solo lì valgono il divieto ai motori e la pagina "non trovata" per la
  scheda di un atto che non è in pubblicazione (decisione del 19 ottobre 2026).
- **Esportazione** (ALBO-17) di atti e metadati in formato aperto, per la conservazione.

### Chi ha adottato l'atto, e come si chiama il file (ALBO-29, ALBO-30)

- **Atti di un'altra amministrazione ospitati sull'albo** (ALBO-29, decisione del
  2026-09-23). Le fonti prevedono che un ente pubblichi sull'albo di un altro, per esempio
  un'unione o un consorzio. Il componente non stabilisce chi risponde dei dati: lo
  stabiliscono le amministrazioni fra loro, di solito in una convenzione. Fa una cosa sola:
  ogni atto ospitato porta **l'indicazione dell'amministrazione che l'ha adottato**, e il
  pubblico la vede nell'elenco, nella scheda e nei risultati della ricerca. Le
  amministrazioni ospitate sono un elenco configurato. Finché l'elenco è vuoto la domanda
  non compare, perché un atto che non può essere di nessun altro non ha niente da
  dichiarare; appena l'elenco ha una voce, ogni atto pretende la scelta prima di andare in
  verifica, **senza nessuna risposta preselezionata**, perché un atto ospitato attribuito
  per errore all'ente che ospita sarebbe una pubblicazione con l'autore sbagliato.
  L'indicazione è un dato dell'atto: si fissa alla pubblicazione e non cambia se in seguito
  la voce dell'elenco viene rinominata o tolta. L'atto ospitato lo pubblica e lo rimuove il
  personale dell'ente che ospita, con i permessi di sempre: accessi separati riservati
  all'ente ospitato non esistono, e si aggiungono se qualcuno li chiede.
- **Il nome del file scaricato** (ALBO-30, decisione del 2026-09-23). Il rischio che il
  Garante chiama decontestualizzazione è quello di un documento che circola da solo, lontano
  dall'albo, senza più niente che dica che era un atto pubblicato, quando e fino a quando.
  Il documento non si tocca: scriverci sopra romperebbe la firma digitale e lo renderebbe
  diverso dall'atto adottato (ALBO-09). Quello che il componente può fare senza toccarlo è
  dare al file scaricato **un nome che porta il numero di repertorio e le date di
  pubblicazione**, per esempio `albo-2026-0123-dal-01-10-al-16-10.pdf`. Il nome non contiene
  né l'oggetto dell'atto né il nome originale del file, perché l'uno e l'altro possono
  contenere dati personali. Il contenuto scaricato resta identico, byte per byte, a quello
  pubblicato.

### Le scelte che spettano all'amministrazione, e il disservizio (ALBO-31, ALBO-32, ALBO-33)

**Ogni impostazione spiega la scelta che chiede** (regola decisa il 2026-10-08). Quando il
componente lascia una scelta all'amministrazione, la schermata in cui la si compie dice, con
parole semplici: che cosa prevede la norma aggiornata, citata per estremi; quali sono le
scelte possibili; che cosa comporta ciascuna per il cittadino che consulta l'albo e per chi
prepara e pubblica gli atti. Nessuna scelta è preselezionata: finché l'amministrazione non
sceglie, la funzione che ne dipende resta ferma e la schermata lo dice. Vale per ALBO-32 e
ALBO-33 e per ogni impostazione futura.

- **Proroga per disservizio** (ALBO-31, decisione del 2026-10-08). Le linee guida AgID sulla
  pubblicità legale considerano compiuto un giorno di pubblicazione se il documento è
  rimasto disponibile complessivamente per almeno dodici ore, e prorogano il periodo di un
  giorno per ciascun giorno sotto quella soglia, sulla base di un'attestazione del
  responsabile della pubblicazione o di un suo delegato. Senza questa funzione, dopo un
  guasto del sito l'unica strada sarebbe ripubblicare, con un numero nuovo e il conteggio
  che riparte. È l'**unico caso in cui una data di fine si sposta in avanti**: lo dispone
  solo chi possiede il permesso di pubblicare, indicando i giorni sotto soglia, che devono
  essere già trascorsi, e allegando l'attestazione, che è obbligatoria. Ogni atto che era in
  pubblicazione in quei giorni riceve tanti giorni in più quanti sono i giorni sotto soglia
  caduti nel suo periodo. Numero di repertorio e data di inizio non cambiano. Ogni proroga
  finisce nel registro con la fine precedente, la nuova, chi l'ha disposta e
  l'attestazione, e il referto la riporta. Non si annulla: un errore si corregge con una
  defissione anticipata, che ha le sue regole. **Punto aperto**: un atto la cui fine è già
  passata quando la proroga viene disposta è uscito dalla vista; se la proroga lo riporti
  consultabile, e da quale giorno si contino i giorni mancanti, si decide nella scheda
  [`proroga-per-disservizio.md`](implementazione/proroga-per-disservizio.md), prima del
  codice. Lo stato "defisso" non è memorizzato da nessuna parte: la scadenza si legge dalla
  data di fine, quindi un atto con la fine spostata in avanti torna consultabile da solo.
- **Fine in un giorno festivo** (ALBO-32, decisione del 2026-10-08). Quando la fine
  calcolata cade di domenica o in un giorno festivo, le regole generali sui termini (art.
  2963 c. 3 del codice civile, art. 155 c. 4 del codice di procedura civile) la spostano al
  primo giorno seguente non festivo. Che valgano anche per il periodo di affissione è una
  lettura ragionevole, che nessun testo dice in modo esplicito: per questo **la sceglie
  l'amministrazione**, accendendo o spegnendo lo slittamento, senza preselezione. L'elenco
  dei giorni festivi sta in configurazione, con il patrono e con le feste nazionali vigenti,
  ciascuna con l'estremo della norma che la istituisce: le feste nazionali cambiano per
  legge, e un elenco scritto nel codice invecchia in silenzio. Lo slittamento si applica nel
  calcolo della fine al passaggio a pubblicato (ALBO-27) e a ogni proroga (ALBO-31). Finché
  la scelta non è fatta, pubblicazione e proroga si rifiutano: nessuna delle due sa quale
  fine scrivere. La fine calcolata prima dello slittamento e i festivi saltati restano nel
  registro, e le fini già scritte non cambiano quando l'elenco cambia. Com'è costruito: scheda
  [`slittamento-ai-festivi.md`](implementazione/slittamento-ai-festivi.md).
- **Responsabile del procedimento, ufficio, richiedente** (ALBO-33, decisione del
  2026-10-08). Chi consulta un atto trova utile sapere a chi rivolgersi; la legge chiede di
  indicare ufficio e responsabile in altri momenti del procedimento (l. 241/1990, art. 8) e
  non nella pubblicazione all'albo, e l'atto di solito li riporta già nel testo. Se
  mostrarli sulla scheda pubblica, e se chiederli a chi redige gli atti nuovi, lo **sceglie
  l'amministrazione**. Chiederli è un campo in più da compilare per ogni atto: la schermata
  lo dice. Sugli atti portati da un albo precedente questi dati si conservano sempre,
  qualunque sia la scelta, perché una migrazione non perde informazioni. La scelta è una per
  dato; senza scelta i dati non si chiedono e non si mostrano, e l'albo pubblica comunque,
  perché la scelta non tocca niente di ciò che la norma chiede alla pubblicazione.
  Responsabile e ufficio si scelgono da due elenchi tenuti da chi pubblica; il richiedente si
  scrive. I campi sono facoltativi; alla pubblicazione i valori si fissano e vanno nel
  registro (decisioni del 2026-10-17).

### Il passaggio da un albo precedente (ALBO-35)

Un ente che cambia albo non riparte da zero: gli atti, i numeri e i documenti del registro
precedente vengono con lui. Prima di portare qualcosa, l'albo **legge il backup del plugin
"Albo Pretorio On line" e mostra cosa porterebbe, senza scrivere niente** (decisione del
2026-09-30, confermata l'8 ottobre 2026): per ogni atto numero, date, durata, tipo, dati e
documenti, se arriverebbe visibile al pubblico, e i conflitti e i dubbi da risolvere prima.
Le date sono fatti avvenuti e non si ricalcolano; da quel momento vale la scadenza di questo
albo, quindi un atto la cui fine è passata arriva invisibile (ALBO-05). I numeri si
conservano, e l'ultimo numero usato è una proposta che la dichiarazione della partenza
(ALBO-08) può usare, non un valore scritto da sé. Ogni durata porta la sua origine; l'origine
della durata di un tipo nuovo la dichiara chi importa, senza valore proposto. Dove decidere
spetta all'amministrazione, il rapporto lo segnala e non sceglie. Il formato letto e le
regole di traduzione sono nella scheda `implementazione/importazione-a-secco.md`.

Dopo il rapporto, **l'importazione vera** scrive gli atti che il rapporto dice portabili, con
una conferma esplicita di chi importa e una seconda, separata, per gli atti ancora in
pubblicazione, che arriverebbero visibili (ALBO-11). Ogni atto conserva numero, anno, date e
documenti di Albo Pretorio On line, byte per byte, e la sua voce di registro dice che la durata ha
origine nelle date scritte in Albo Pretorio On line. La numerazione dell'anno non si tocca: un numero
importato non supera la partenza dichiarata, e la partenza non scende sotto un numero
importato (ALBO-08). Rilanciare non crea doppioni. Quale documento sia il principale, quando
Albo Pretorio On line non lo dice, resta una scelta dell'amministrazione (decisione del 20 ottobre
2026). La scheda è `implementazione/importazione-vera.md`. **Un atto annullato in Albo
Pretorio On line arriva annullato**, con la data e il motivo scritti là, nella stessa
transazione che lo porta: fino alla scadenza il pubblico ne vede l'avviso, senza documenti,
come per un atto annullato in questo albo (sotto-decisione 1 di ALBO-22). La scheda è
`implementazione/importazione-annullati.md`.

Quando "Albo Pretorio On line" è installato **sullo stesso sito**, il backup non serve: le sue
tabelle e la sua cartella dei documenti si leggono direttamente, in sola lettura, con lo
stesso rapporto, la stessa conferma e gli stessi controlli (impronte dei documenti,
numerazione, protezione della cartella, ripresa senza doppioni). La scheda è
`implementazione/importazione-dal-sito.md`.

Il passaggio non costringe a riscrivere il sito. Spento il plugin precedente, **il suo codice
breve `[Albo]`, con qualunque attributo, mostra la pagina pubblica di questo albo**, e le
pagine che lo contengono diventano pagine dell'albo senza toccarle; i due codici minori
`[AlboAtto]` e `[AlboGruppiAtti]` non mostrano niente. Finché il plugin precedente è acceso
i suoi codici restano suoi. **I vecchi indirizzi della scheda, della stampa e dei documenti
di un atto importato** portano alla scheda nuova solo finché l'atto è in pubblicazione; per
un atto scaduto, non importato o per un indirizzo scritto male rispondono "pagina non
trovata", come un atto mai esistito, perché un rinvio direbbe che l'atto c'è (ALBO-05). Un
atto annullato porta, fino alla scadenza, alla scheda con l'avviso dell'annullamento
(sotto-decisione 1 di ALBO-22).
Nessuna impostazione nuova. La scheda è `implementazione/vecchi-indirizzi.md`.

### Lo storico pubblico (ALBO-36)

Chi cerca un atto la cui pubblicazione è finita oggi lo chiede all'ufficio. Un'amministrazione
può volerlo mettere a disposizione di chiunque, e la norma lo permette a una condizione: finito
il periodo, l'albo non diffonde più i dati personali contenuti negli atti, e se gli atti
restano in rete vanno privati degli elementi che identificano le persone, con il testo
integrale disponibile su richiesta di accesso (Garante, linee guida approvate con provv. n. 243
del 2014, parte seconda, par. 3.a e 2.b). I cinque anni dell'art. 8 c. 3 del d.lgs. 33/2013
valgono per la trasparenza e non per l'albo (stesso par. 3.a).

Per questo **lo storico è una sezione pubblica separata dall'albo** (decisione del 29 ottobre
2026), con quattro regole. È **spento** finché l'amministrazione non lo accende, nella sua
schermata, che spiega norma, scelte ed effetti senza preselezione. **Niente vi entra da sé**: una
persona con il permesso apposito sceglie un atto arrivato regolarmente alla fine. **Mai
l'originale**: nello storico va una copia caricata a parte, da cui sono stati tolti i dati
personali, con un oggetto proprio, e chi la mette conferma di aver controllato documento e
oggetto; dati genetici, biometrici e relativi alla salute non vi entrano mai (d.lgs. 196/2003,
art. 2-septies c. 8). L'originale resta nella consultazione riservata (ALBO-34). **Tutto nel
registro**: chi ha messo che cosa e quando, e chi l'ha tolto e perché, anche su richiesta di
chi vi è nominato. Ogni copia ha una **fine**, calcolata all'ingresso con gli anni che
l'amministrazione ha dichiarato accendendo lo storico, senza un numero proposto: la norma non
fissa un termine per le copie oscurate, e una copia non resta in rete senza una fine. Come
l'albo, lo storico chiede ai motori di non indicizzare le sue pagine. La scheda è
`implementazione/storico-pubblico.md`.

## Cosa resta all'ente

Il plugin rende possibile e automatico il rispetto dei termini; **non decide cosa si
pubblica**. Restano all'ente: il regolamento con i termini per tipo di atto, la nomina
del responsabile, la valutazione sui dati personali di ogni atto, la conservazione a
norma, le risposte agli interessati.

Il **regolamento dell'ente sui dati sensibili e giudiziari** fra questi (decisione del
2026-09-23): il componente non lo chiede e non lo registra, perché della liceità di quello
che si pubblica risponde chi pubblica. Il passaggio obbligato di ALBO-11 resta il momento in
cui quella persona conferma di aver fatto il controllo. Il richiamo al regolamento va nella
guida per l'amministrazione, non nel programma.

## Tabella di riferimento

La colonna **Stato** dice a che punto è il lavoro su ogni requisito, e ha tre valori
soltanto:

- **da fare**: non ancora implementato. Il requisito è scritto e collaudabile, il codice
  non c'è.
- **in corso**: il codice esiste ma i suoi test non sono tutti verdi in CI. Non conta
  come fatto.
- **fatto**: implementato e con tutti i suoi test verdi in CI. È l'unico valore che
  autorizza a dire che il plugin fa quella cosa.

Lo stato lo aggiorna la stessa modifica che lo fa cambiare: passare a **fatto** senza il
test verde è la sola scorrettezza che rende inutile tutta la tabella.

| ID | Stato | In una riga | Fonte principale |
|---|---|---|---|
| ALBO-01 | fatto | Scheda atto: dati, documento principale `[1..1]`, allegati ulteriori `[0..n]`. La bozza si salva incompleta, la pubblicazione no | **norma** l'atto pubblicato dev'essere identificabile e completo dei suoi estremi (l. 69/2009 art. 32). **Prodotto** l'elenco preciso dei campi e la separazione fra salvataggio e pubblicazione |
| ALBO-02 | fatto | Data di fine **obbligatoria per pubblicare**, cioè calcolabile da inizio più durata applicabile. In bozza non esiste ancora | **norma** nessuna pubblicazione a tempo indeterminato (Garante, provv. marzo 2026). **Prodotto** la data come valore che il sistema scrive al passaggio a pubblicato e che nessuno fornisce a mano |
| ALBO-03 | fatto | L'atto scaduto smette di essere pubblico tempestivamente | **norma** il risultato, senza dipendere dal traffico del sito (Garante). **Prodotto** i tre strati, cron esterno, filtro e battito: architettura nostra, non un obbligo |
| ALBO-04 | in corso | Durate per tipo di atto, configurabili, senza default, **ciascuna con l'origine dichiarata**: norma, con i suoi estremi, oppure scelta dell'amministrazione | **norma** l'esistenza di una durata (TUEL art. 124, valido per comuni e province, non universale), e la distinzione fra termine prescritto e periodo scelto dall'amministrazione, che il Garante vuole valutato caso per caso. **Prodotto** la configurabilità per tipo e la forma in cui l'origine è dichiarata, decisa il 2026-09-22. **Da confermare** le durate dei singoli tipi, che dipendono dal regolamento |
| ALBO-05 | fatto | L'atto defisso esce dalla vista pubblica, per chiunque, senza impostazioni che lo tengano visibile e anche se arriva da un albo precedente | **norma** il risultato (Garante, provvedimenti). **Prodotto** la politica `irraggiungibile` dichiarata al meccanismo comune |
| ALBO-06 | fatto | Le pagine dell'atto non vengono indicizzate | **norma** il risultato (Garante, che raccomanda i metatag). **Prodotto** `noindex`, esclusione dalla mappa e politica dichiarata |
| ALBO-07 | da fare | Referto di pubblicazione congelato | **da confermare**: la prassi non è una fonte. Contenuto e obbligatorietà vanno verificati contro il regolamento, e l'unità è bloccata da quella conferma |
| ALBO-08 | fatto | Repertorio progressivo annuale, assegnato dal sistema. Unico, progressivo, assegnato una sola volta, mai riutilizzato. Nel primo anno d'uso il numero di partenza lo dichiara l'amministrazione, senza valore predefinito | **prodotto** scelta decisa il 2026-09-23: la prassi della pubblicità legale usa il repertorio, le fonti non lo impongono. Decisi lo stesso giorno la partenza dichiarata e il divieto di correggerla dopo il primo numero. L'assenza assoluta di buchi non è promessa |
| ALBO-09 | fatto | Integrità del documento pubblicato | **norma** il risultato (linee guida AgID doc. informatici). **Prodotto** immodificabilità e rettifica come atto nuovo, con **un'unica eccezione dichiarata**, la sostituzione per oscuramento di ALBO-12 |
| ALBO-10 | fatto | Tracciabilità delle operazioni sugli atti | **norma** responsabilizzazione e tracciabilità (GDPR art. 5). **Prodotto** il registro solo in aggiunta del meccanismo comune è la soluzione scelta, non l'unica |
| ALBO-11 | fatto | Liceità del trattamento dei dati particolari | **norma** il risultato (d.lgs. 196/2003 artt. 2-ter, 2-septies). **Prodotto** il passaggio obbligato con conferma esplicita |
| ALBO-12 | in corso | I dati eccedenti non finiscono nella versione pubblica, e se ci sono finiti si sostituisce l'allegato con la versione oscurata senza far ripartire il termine | **norma** minimizzazione, l'originale non va esposto (GDPR art. 5.1.c); divieto assoluto di diffondere dati genetici, biometrici e sulla salute (d.lgs. 196/2003 art. 2-septies c. 8). **Prodotto** la coppia originale riservato più versione oscurata, la sostituzione come unica eccezione a ALBO-09, e la scelta che il termine non riparta: i testi impongono che la diffusione vietata cessi e tacciono sull'effetto dell'oscuramento sul periodo |
| ALBO-13 | fatto | I documenti pubblicati sono accessibili | **norma** il risultato (l. 69/2009 art. 32 che rinvia a l. 4/2004 art. 11). **Prodotto** l'avviso euristico al caricamento, che segnala un indizio e non blocca |
| ALBO-14 | fatto | Niente anti copia che rompa l'accessibilità | **norma** l'accessibilità non si comprime per ostacolare il prelievo (Garante, l. 4/2004) |
| ALBO-15 | fatto | Separazione dall'amministrazione trasparente | **norma** finalità e durate diverse (d.lgs. 33/2013, Garante). **Prodotto** una copia per sezione, ciascuna con il suo ciclo di vita (decisione del 31 ottobre 2026). Provata nel collaudo congiunto della trasparenza, T-168..T-169 |
| ALBO-16 | fatto | Ricerca e filtri accessibili | **prodotto**, con l'accessibilità come vincolo di norma |
| ALBO-17 | fatto | Gli atti sono versabili in conservazione | **norma** il risultato (linee guida AgID doc. informatici). **Prodotto** l'export in formato aperto |
| ALBO-18 | fatto | L'atto scaduto non è pubblico su nessun percorso | **norma** il risultato (Garante, provv. marzo 2026). **Prodotto** il filtro in interrogazione sui percorsi di WordPress, il cui elenco dipende da WordPress e non dalla norma |
| ALBO-19 | fatto | Battito di controllo con avviso | **prodotto**, motivato dal guasto silenzioso sanzionato nel provv. Garante marzo 2026 |
| ALBO-20 | fatto | L'atto defisso non viene più servito a nessuno | **norma** il risultato (Garante). **Prodotto** esclusione dalla memoria di pagina oppure invalidazione immediata: due strade, la scelta è nostra. Scelta l'esclusione: nessuna risposta dell'albo si lascia conservare, nemmeno dal visitatore anonimo, e vale anche per la versione uscente di una sostituzione per oscuramento a pubblicazione attiva |
| ALBO-21 | fatto | Scadenza sull'ora civile italiana | **prodotto**: correttezza tecnica, nessuna fonte esterna |
| ALBO-22 | in corso | Stati dell'atto, transizioni consentite, chi prepara e chi pubblica come permessi distinti | **prodotto**, decisione chiusa il 2026-09-21: la tabella delle transizioni è nella nota qui sotto. Quattro sotto-decisioni ne sono seguite, di cui **due restano aperte** e nessuna blocca l'unità; la quarta, sulle cause che legittimano la defissione anticipata, è chiusa il 2026-09-22, la prima, su che cosa il pubblico vede di un annullato, il 2026-10-22 |
| ALBO-27 | in corso | **La pubblicazione non si programma.** La data di inizio la scrive il sistema al passaggio a pubblicato, non è modificabile e non può stare nel futuro; nello stesso istante scrive la data di fine come inizio più durata applicabile, così che nessun valore calcolato prima della pubblicazione possa accorciare il periodo | **prodotto**, deciso il 2026-09-22. L'albo sostituisce la bacheca di carta, dove programmare non era possibile. Se un'amministrazione lo chiederà, si costruirà allora |
| ALBO-28 | fatto | Le pagine che il componente genera (elenco, scheda, ricerca) sono accessibili con i soli mezzi del componente, qualunque tema usi il sito | **norma** la pubblicazione applica i requisiti di accessibilità (l. 69/2009 art. 32 c. 1, che rinvia a l. 4/2004 art. 11), e l'obbligo è dell'amministrazione. **Prodotto** che ne risponda il componente da solo, senza chiedere niente al tema, deciso il 2026-09-23. Limiti dichiarati: stili sovrascritti dal tema, documenti dell'ente |
| ALBO-29 | fatto | Ogni atto ospitato di un'altra amministrazione porta e mostra al pubblico l'amministrazione che l'ha adottato. La scelta è obbligatoria e senza preselezione appena l'elenco delle amministrazioni ospitate ha una voce | **norma** la pubblicazione sull'albo di un altro ente è prevista (TUEL art. 124 c. 2, l. 69/2009 art. 32 c. 3); i ruoli sui dati li stabiliscono gli enti fra loro. **Prodotto** l'indicazione mostrata e l'assenza di accessi separati, deciso il 2026-09-23 |
| ALBO-30 | fatto | Il file scaricato ha un nome con numero di repertorio e date di pubblicazione, senza oggetto e senza il nome originale; il contenuto resta identico | **norma** il rischio di decontestualizzazione (Garante, delib. 243/2014 par. 2.d). **Prodotto** il nome del file come unica misura che non tocca il documento firmato, deciso il 2026-09-23; il formato esatto è nostro |
| ALBO-31 | in corso | Proroga per disservizio: chi pubblica, con attestazione obbligatoria, allunga la fine degli atti in pubblicazione di un giorno per ogni giorno trascorso sotto le dodici ore di disponibilità; repertorio e inizio invariati, tutto nel registro | **norma** linee guida AgID sulla pubblicità legale, regola delle dodici ore (estremi del punto da verificare sul testo ufficiale). **Prodotto** chi la dispone, l'attestazione obbligatoria, l'irrevocabilità, deciso il 2026-10-08 |
| ALBO-32 | fatto | Slittamento della fine al primo giorno non festivo, acceso o spento dall'amministrazione senza preselezione, con l'elenco dei festivi in configurazione | **norma** c.c. art. 2963 c. 3, c.p.c. art. 155 c. 4, la cui applicazione al periodo di affissione è interpretativa. **Prodotto** la scelta lasciata all'amministrazione, decisa il 2026-10-08 |
| ALBO-34 | in corso | Consultazione riservata degli atti scaduti: una schermata dell'amministrazione, in sola lettura, per chi ha il permesso apposito, con ricerca e documenti; non riapre niente sul sito pubblico | **prodotto**, deciso il 2026-10-17: la conservazione degli atti per gli uffici è prassi, la norma chiede solo che lo scaduto non sia più pubblico. Il certificato di pubblicazione (ALBO-07) resta fuori finché non se ne conferma il contenuto |
| ALBO-35 | in corso | Importazione dal plugin "Albo Pretorio On line": lettura del backup e rapporto di cosa si porterebbe, atto per atto, con conflitti e dubbi, senza scrivere niente; poi, con una conferma esplicita, scrittura degli atti portabili con numero, date e documenti di Albo Pretorio On line, senza doppioni e senza toccare la numerazione dell'anno; dopo il passaggio il vecchio codice breve e i vecchi indirizzi portano alla pagina nuova, solo per gli atti in pubblicazione | **prodotto**, deciso il 2026-09-30 e confermato il 2026-10-08: il passaggio da un albo precedente senza ripartire da zero. Le regole che il rapporto applica sono quelle degli altri requisiti (ALBO-05, ALBO-08, ALBO-11, ALBO-33) |
| ALBO-36 | in corso | Storico pubblico separato dall'albo: spento finché l'amministrazione non lo accende dichiarando gli anni di ogni copia; vi entra solo una copia oscurata, scelta da chi ha il permesso apposito con conferma del controllo; ogni ingresso e uscita nel registro; la copia sparisce alla sua fine e si toglie in ogni momento; l'atto scaduto resta irraggiungibile | **norma** finito il periodo l'albo non diffonde più dati personali, gli atti mantenuti in rete vanno resi anonimi, fuori dai motori (Garante, provv. 243/2014 parte seconda par. 2.a, 2.b, 3.a); d.lgs. 196/2003 art. 2-septies c. 8. **Prodotto** l'esistenza dello storico, la separazione, gli anni dichiarati, il permesso e la conferma, decisi il 2026-10-29 |
| ALBO-33 | fatto | Responsabile del procedimento, ufficio e richiedente: mostrarli e chiederli sugli atti nuovi lo sceglie l'amministrazione, dato per dato; sugli atti migrati si conservano sempre | **prodotto**, deciso il 2026-10-08; l. 241/1990 art. 8 come contesto, non come obbligo di pubblicazione |
| ALBO-23 | fatto | All'attivazione l'insieme minimo di permessi sul tipo atto arriva all'amministratore | **prodotto** |
| ALBO-24 | fatto | A ogni aggiornamento i permessi nuovi arrivano ai ruoli che avevano già gli altri | **prodotto** |
| ALBO-25 | fatto | Se nessun ruolo possiede i permessi del tipo atto, l'amministrazione lo segnala | **prodotto** |
| ALBO-26 | fatto | Il componente crea e configura un proprio ruolo per la pubblicazione | **prodotto** |

### Come si legge la colonna delle fonti

Tre categorie, e la distinzione non è formale: dice quanto è discutibile un requisito.

- **norma**: esiste un **risultato obbligatorio**, con una fonte primaria. Non significa che
  tutta la riga sia intoccabile: la norma dice che cosa deve essere vero alla fine, e il modo
  con cui il componente lo garantisce resta quasi sempre una nostra decisione. Per questo
  quasi tutte le righe marcate "norma" portano anche una parte marcata "prodotto", nella
  stessa cella, dopo il risultato obbligatorio. Tenerle separate serve a una cosa precisa: se
  "cron esterno" e "il Garante lo impone" stanno insieme senza distinzione, quella scelta
  tecnica non la riapre più nessuno, nemmeno quando ha smesso di essere la migliore.
- **prodotto**: la scelta è nostra. Motivata, ma nostra, e si può discutere.
- **da confermare**: dipende dal regolamento dell'amministrazione o da una fonte che non
  abbiamo ancora reperito. Finché non è confermata è un'ipotesi, non un impegno, e l'unità
  che la costruisce è bloccata da quella conferma.

Fino al 2026-09-11 questa colonna aveva una categoria sola, e formule come "prassi di
pubblicità legale" o "operativo" stavano accanto al GDPR: facevano sembrare obblighi di legge
delle decisioni progettuali nostre.

### Nota su ALBO-22: la decisione, e le sotto-decisioni che ne sono seguite

Era una decisione presa a metà, ed è stata chiusa il **2026-09-21**, prima di aprire l'unità
che costruisce il flusso di pubblicazione e non insieme a essa. Il motivo dell'ordine resta
quello di sempre: chi implementa un flusso mentre lo sta specificando sceglie la strada che
il codice gli rende comoda, e la specifica diventa il resoconto di quello che è uscito.

**Le cinque situazioni** restano quelle già decise: bozza, in verifica, pubblicato, defisso,
annullato.

#### Il criterio con cui il disegno è stato scelto

Erano possibili tre disegni, che si distinguono su due domande: se il passaggio in verifica
sia obbligatorio, e se chi pubblica possa essere la stessa persona che ha preparato l'atto.

1. verifica obbligatoria e **due persone necessariamente diverse**;
2. verifica obbligatoria, **una persona sola ammessa** se possiede entrambi i permessi;
3. **verifica facoltativa**, con la possibilità di pubblicare direttamente da bozza.

È stato scelto il **secondo**. Il primo è contenuto nel secondo: un ente che vuole le due
firme distinte ottiene esattamente quel comportamento non assegnando a nessuno entrambi i
permessi, e il meccanismo dei ruoli del componente lo consente già senza una riga di codice
in più. Imporlo a tutti avrebbe invece cablato nel componente una regola organizzativa che
cambia da ente a ente, proprio ciò che le regole di sviluppo vietano, e reso il componente
inservibile dove una persona sola fa tutto il lavoro. Il terzo è stato scartato perché
sposterebbe il controllo sui dati personali (ALBO-11) da un passaggio obbligato a una
conferma dentro l'azione di pubblicazione: un punto solo invece di due, sul requisito che
nasce dai provvedimenti del Garante del marzo 2026.

#### Le transizioni consentite, e chi le compie

| Da | A | Chi | Condizioni |
|---|---|---|---|
| (nuovo) | bozza | chi redige | nessuna: la bozza si salva incompleta |
| bozza | bozza | chi redige | nessuna |
| bozza | in verifica | chi redige | devono esserci tutti i dati che la pubblicazione pretende, durata applicabile compresa, cioè quella del tipo o quella propria dell'atto (ALBO-01, ALBO-02, ALBO-04). Le due date no: le scrive il sistema alla pubblicazione (ALBO-27) |
| in verifica | bozza | chi pubblica | motivazione obbligatoria, che finisce nel registro (ALBO-10). L'atto torna modificabile |
| in verifica | pubblicato | chi pubblica | conferma esplicita del controllo sui dati personali (ALBO-11). Tutto o niente |
| pubblicato | defisso | il compito pianificato | alla scadenza. È una registrazione, non un interruttore: vedi il vincolo più sotto |
| pubblicato | defisso | chi pubblica | motivazione obbligatoria, e **soltanto su un atto non ancora scaduto** |
| pubblicato | annullato | chi pubblica | motivazione obbligatoria. L'atto conserva numero, stato e motivo |
| defisso | annullato | chi pubblica | come sopra |

**"Chi pubblica" vuol dire chi possiede l'insieme di permessi di chi pubblica**, non una
persona sola nominata da qualche parte. Dentro quell'insieme la defissione e l'annullamento
hanno una capability propria, distinta da quella per pubblicare: oggi arriva insieme alle
altre, ed è ciò che permetterà di riservare la defissione anticipata a un responsabile
distinto, se la sotto-decisione aperta si chiuderà in quel senso, senza toccare il codice.
La mappa delle capability sta in `dati.md`.

**Chi redige e chi pubblica possono essere la stessa persona**, se possiede entrambi i
permessi. I due passaggi restano due, e il controllo sui dati personali sta nel secondo.

**Un atto in verifica non è modificabile**, né da chi redige né da chi pubblica. Se va
corretto torna in bozza con la sua motivazione. L'invariante è: **quello che è stato
verificato è quello che esce.**

**Tutto il resto è vietato, e non per omissione.** In particolare: non si pubblica saltando
la verifica; non si torna indietro da pubblicato, defisso o annullato, per nessuno e da
nessun ingresso, amministratore compreso; annullato è terminale; un atto pubblicato, defisso
o annullato non si cancella (ALBO-09).

**Cosa succede a una transizione rifiutata.** L'atto resta nello stato in cui era, e la riga
nella banca dati non attraversa mai lo stato richiesto: nessuna riparazione tardiva. Chi ha
tentato da una schermata riceve il motivo; chi ha tentato da un programma riceve la
segnalazione destinata a chi scrive codice.

#### Il vincolo che il flusso non può contraddire

Lo **stato memorizzato** e la **condizione di scadenza** sono due cose diverse. Alla
mezzanotte del giorno dopo la data di fine l'atto diventa **immediatamente invisibile al
pubblico**, per opera del filtro in lettura, anche se nella banca dati risulta ancora
"pubblicato". Il compito pianificato porterà poi lo stato memorizzato a "defisso", e se non
gira quel passaggio non avviene, senza che cambi nulla di ciò che il pubblico vede. Nessuna
transizione della tabella può quindi essere usata come condizione di visibilità, e "defisso"
in particolare è una registrazione contabile: la conformità non dipende da uno stato scritto
da qualcuno, e questo è già costruito e collaudato nel meccanismo comune.

Da qui discende la condizione sulla defissione anticipata: si dispone **solo su un atto non
ancora scaduto**, perché su uno scaduto non c'è niente da anticipare. È già invisibile, e il
compito pianificato lo registrerà.

**Come fa sparire l'atto la defissione anticipata, visto che il filtro guarda la data.** È la
domanda che il vincolo qui sopra rende obbligatoria, e ammette una risposta sola: la
defissione anticipata **riporta indietro la data di fine pubblicazione**, e da quel momento
l'atto sparisce per la ragione di sempre, cioè perché il filtro legge una data passata. Lo
stato "defisso" resta la registrazione di quello che è accaduto e non diventa mai la causa
dell'invisibilità. Ogni altra soluzione farebbe consultare lo stato al filtro in lettura, che
è esattamente ciò che questo componente esiste per evitare.

Da quella risposta discende un dettaglio facile da sbagliare, che va scritto qui perché chi
implementa non lo dedurrebbe da solo: il meccanismo comune tiene la fine della pubblicazione
come **giorno civile** e considera scaduto il contenuto **dalla mezzanotte del giorno dopo**.
Scrivere la data di oggi quindi non toglie niente dalla vista fino a stanotte. Per far
sparire l'atto nell'istante in cui la defissione è disposta si scrive **il giorno precedente
a quello in cui la si dispone**, e la riga di collaudo lo verifica guardando l'orologio e non
lo stato.

La data di fine pianificata non va perduta: la modifica finisce nel registro delle operazioni
(ALBO-10), che è solo in aggiunta, insieme a chi l'ha disposta, quando e perché. Da qui
discende un vincolo che l'unità del referto eredita: il referto di pubblicazione (ALBO-07)
attesta il periodo effettivamente compiuto, e dopo una defissione anticipata quel periodo non
coincide più con la data di fine memorizzata. Il referto va quindi costruito sul registro e
non sul metadato, e dal registro prende anche la dichiarazione dell'amministrazione su che
cosa la rimozione comporti per l'adempimento, quando c'è.

#### Quattro sotto-decisioni, di cui due restano aperte, e nessuna blocca l'unità

1. **Un atto annullato prima della scadenza resta visibile al pubblico, con lo stato
   dichiarato?** Negli albi la pubblicazione dell'annullamento ha una sua funzione
   informativa. La transizione si costruisce comunque: che cosa il pubblico veda di un atto
   annullato è una domanda sul filtro in lettura, separata da chi può compiere il passaggio.
   **Chiusa il 2026-10-22 con "Solo l'avviso"**: l'annullato resta nell'elenco pubblico fino
   alla sua scadenza, con numero, oggetto, data e motivo dell'annullamento; i suoi documenti
   non si scaricano più, con lo stesso rifiuto dei documenti di un atto scaduto; dalla
   scadenza sparisce come ogni altro atto. Righe A-224..A-230 di `collaudo.md`, scheda
   `implementazione/annullamento.md`. Lo stesso vale per gli atti annullati in Albo Pretorio
   On line e importati: righe A-231..A-234, scheda `implementazione/importazione-annullati.md`.
2. **Chi dispone la defissione anticipata.** Qui è attribuita a chi pubblica, **in via
   provvisoria**. Alcuni enti la riservano a un responsabile nominato, che sarebbe una terza
   figura. La riga di collaudo prova la forma provvisoria e la marca come tale.
3. **Se il giorno civile sia una granularità sufficiente.** Scrivere il giorno precedente
   toglie l'atto dalla vista subito, ma lascia memorizzata una data di fine che per un giorno
   non dice il vero, e il fatto esatto resta solo nel registro. L'alternativa è chiedere al
   meccanismo comune un termine più fine del giorno intero, che però è una modifica di quel
   componente e non di questo. Qui si tiene il giorno precedente, **in via provvisoria**,
   perché fra le due direzioni sbaglia in quella che toglie l'atto dalla vista invece che
   lasciarcelo.

4. **Quali cause legittimano la defissione anticipata. Chiusa il 2026-09-22.** Va scritto
   qui perché nessun'altra riga di questo documento lo dice: **nessun requisito del
   catalogo chiede la defissione anticipata**, e la fonte di ALBO-22 è "prodotto". La
   transizione è entrata disegnando la macchina degli stati, non perché una norma la
   reclami.

   La domanda è stata portata alla lettura delle fonti, che ha risposto il 2026-09-22, e la
   risposta cambia la forma della transizione invece di limitarsi a nominarne il titolare.
   **Accorciare la pubblicazione di un atto regolare non è una funzione che il componente
   offre**, e la frase vale per un solo tipo di durata, cioè quando il termine è fissato
   dalla disciplina applicabile all'atto. L'art. 124 del TUEL prescrive per le deliberazioni
   degli enti locali quindici
   giorni **consecutivi**, e intesta a "specifiche disposizioni di legge", cioè a un'altra
   norma e non all'amministrazione che pubblica, la facoltà di fissare un termine diverso.
   L'art. 32 della legge 69/2009 lega l'assolvimento degli obblighi alla pubblicazione, ma
   che cosa valga una pubblicazione interrotta non lo dice: è la valutazione che il
   componente lascia all'amministrazione (più sotto, decisione del 2026-09-23). Il divieto
   di accorciare un termine prescritto regge sull'art. 124, non su questo. Allo stesso
   divieto si era appoggiata anche la regola dell'oscuramento prima del termine, letta come
   regola propria del regime della trasparenza e del suo arco di cinque anni. Quell'appoggio è stato ridimensionato il 2026-09-22: al
   paragrafo 7 il Garante motiva con la proporzionalità, che è un principio generale e non un
   calendario, quindi la questione resta aperta e l'argomento non porta peso. La conclusione
   regge sull'art. 124, non su questo.

   Restano pacifiche le rimozioni anticipate che **non accorciano il termine**, perché
   tolgono dalla vista una pubblicazione che in quella forma non doveva esserci: dati idonei
   a rivelare lo stato di salute, quando il documento non è oscurabile; pubblicazione priva
   di una norma che prescriva l'affissione di quell'atto, dove un termine non era mai
   cominciato; dati inesatti o non aggiornati, perché l'amministrazione mette a disposizione
   soltanto dati esatti e aggiornati, e un dato può essere pertinente, necessario, coperto da
   una base normativa e insieme sbagliato; ordine di un'autorità. Il caso dei dati eccedenti
   **non è una rimozione**: si sostituisce il file con la versione oscurata e il termine
   continua a correre, ed è ALBO-12, non una transizione di questa tabella. Resta fuori
   dall'elenco, ed è bene che resti fuori, la richiesta dell'interessato che **non porti con sé
   nessuna delle cause ammesse**, cioè su dati pertinenti, esatti e aggiornati: quel
   bilanciamento lo fa l'amministrazione con il proprio responsabile della protezione dei dati,
   e il componente registra la decisione e chi l'ha presa (ALBO-10). Da chi arrivi la
   segnalazione non cambia niente: se l'interessato segnala un dato inesatto o non aggiornato,
   la causa è quella e sta nell'elenco, perché a legittimare la rimozione è il difetto del
   dato e non la via per cui se ne è venuti a conoscenza.

   **Che natura ha questo elenco.** È un elenco di cause pacifiche, cioè di casi che i testi
   letti sostengono senza discussione, e non un elenco tassativo: dire che altre cause non
   possano esistere non lo dice nessuna fonte, e la quinta voce è arrivata dopo le altre
   quattro proprio perché mancava. Che nel componente l'elenco resti **chiuso** è quindi una
   scelta di prodotto, ampliabile per configurazione senza toccare il codice, e vale finché
   qualcuno non chiede il contrario: serve a impedire che "accorciare il termine" rientri
   dalla porta di servizio come motivazione scritta a mano.

   **La forma da tenere è quindi questa**: la transizione da pubblicato a defisso resta una
   sola, il motivo non è testo libero ma una causa scelta fra quelle dell'elenco, e nessuna
   maschera consente di accorciare il termine di un atto regolare come normale operazione di
   redazione.

   **Che cosa comporta la rimozione per l'adempimento. Decisa il 2026-09-23.** I testi
   impongono che la diffusione vietata cessi, e su che cosa ne sia della pubblicazione
   tacciono: se valga per i giorni trascorsi o vada rifatta non lo dice nessuna fonte letta.
   Il componente quindi **non lo calcola e non lo presume, lo chiede all'amministrazione e lo
   registra**. La dichiarazione è una scelta fra due valori, "la pubblicazione vale per il
   periodo trascorso" e "la pubblicazione va rifatta", senza valore preselezionato, perché
   un valore proposto dal programma sarebbe una valutazione presa al posto di chi deve
   prenderla. **La rimozione non la aspetta**: la diffusione vietata cessa subito, e la
   dichiarazione si rende insieme alla defissione anticipata oppure dopo, una volta sola, da
   chi possiede il permesso di disporre la defissione. Finché manca, il referto (ALBO-07) dice
   che non è stata resa, invece di supplire; resa dopo che il referto è stato congelato, vi si
   aggiunge come appendice e non lo riscrive. Nessuno dei due valori cambia date, stato,
   numero di repertorio o visibilità, e "va rifatta" non crea da sé un atto nuovo: la nuova
   pubblicazione è un atto nuovo, con il suo numero e il suo termine. La dichiarazione esiste
   solo dopo una defissione anticipata: non dopo la scadenza naturale, dove il termine si è
   compiuto, né dopo una sola sostituzione per oscuramento, dove il conteggio non riparte per
   scelta di prodotto (ALBO-12). Si lega **all'evento** della defissione anticipata registrato,
   non allo stato del momento: resta quindi possibile anche se l'atto viene poi annullato, e
   il compito pianificato, che porta a defisso solo gli atti ancora pubblicati, non la tocca.
   Il permesso è quello di disporre la defissione, non quello di pubblicare, e non si chiede
   un perché: la dichiarazione è essa stessa la risposta. Per l'annullamento la stessa
   domanda non si pone: l'annullato resta in vista fino alla sua scadenza (sotto-decisione 1),
   quindi il periodo di pubblicazione non si accorcia.

   **Il caso opposto esiste e non va confuso con questo.** Dove la norma un termine non lo
   fissa, il periodo lo individua l'amministrazione, e il Garante dice che quel periodo non
   può superare quello ritenuto necessario, valutato caso per caso. Lì la durata configurata
   per il tipo di atto è un massimale che l'ente si è dato, non un termine di legge, e
   sceglierne uno più breve **sul singolo atto, prima di pubblicarlo**, è esattamente la
   valutazione che la fonte gli chiede. La regola in una riga: si può accorciare ciò che
   l'ente ha scelto, non ciò che la norma ha prescritto. Riguarda la scelta motivata di una
   **durata propria** mentre l'atto è in bozza, dalla quale il sistema calcolerà la fine
   alla pubblicazione (ALBO-27), e non tocca nulla di quanto detto sopra, che vale a
   pubblicazione avvenuta. **ALBO-04 porta quindi, per ogni durata configurata,
   l'indicazione di dove viene, se da una norma o da una scelta dell'amministrazione**,
   deciso il 2026-09-22: senza quell'indicazione il componente non saprebbe quale dei due
   casi ha davanti, e finirebbe per vietare tutto o per permettere tutto. Una durata di
   origine normativa porta anche gli estremi della norma, perché un'origine dichiarata e
   non verificabile vale quanto un'origine assente.

   L'art. 134 del TUEL, letto nel testo vigente il 2026-09-22, corrobora questa conclusione
   senza però disciplinare gli effetti di un'interruzione della pubblicazione, che nessun testo
   regola. Il comma 3 dice che le
   deliberazioni non soggette a controllo diventano esecutive **dopo il decimo giorno dalla
   loro pubblicazione**: la durata non è un contenitore che si svuota quando la finalità
   sembra raggiunta, è l'orologio da cui decorre un effetto giuridico, e chi togliesse
   l'atto al settimo giorno toglierebbe il presupposto di un termine ancora in corso. Due
   dettagli dello stesso articolo vanno nella stessa direzione, pur senza provarla. I due
   termini partono insieme e hanno lunghezza diversa, dieci giorni e quindici: se il termine
   fosse un tetto da abbassare a scopo raggiunto, il decimo giorno sarebbe il taglio naturale,
   e la legge invece lascia correre fino al quindicesimo. È un argomento difendibile e non una
   dimostrazione, perché a che cosa servano i cinque giorni ulteriori la legge non lo dice.
   E l'urgenza ha già la sua valvola nel comma 4, la dichiarazione di immediata
   eseguibilità, che opera sull'efficacia dell'atto e non sulla durata della pubblicazione:
   l'ordinamento ha previsto il caso "serve che valga subito" e vi ha risposto senza toccare
   l'albo.

   **La sotto-decisione è chiusa il 2026-09-22**, ed è chiusa nel solo modo che conta: la
   riga di collaudo che rifiuta una defissione anticipata con una causa fuori elenco è
   scritta, quindi la restrizione non vive più soltanto in questa nota.

   Questa risposta aveva portato alla luce una contraddizione, **risolta poi lo stesso
   2026-09-22** e qui conservata perché spiega da dove viene l'eccezione. Le fonti impongono,
   per il caso dei dati eccedenti, che la diffusione vietata cessi, e la risposta scelta è
   sostituire il file esposto con la versione oscurata; che il termine continui a correre è
   invece scelta del componente, perché le fonti tacciono. Ma ALBO-09 prescriveva
   l'immodificabilità del documento pubblicato e la rettifica come atto nuovo, e il catalogo
   di collaudo lo verificava proprio sull'allegato di un atto pubblicato. Le due prescrizioni
   non stavano insieme. La decisione presa è che cede ALBO-09, con **un'unica eccezione
   dichiarata** e non con un'apertura generale: la sostituzione vale solo per oscurare, non
   fa ripartire il termine, non cambia il numero di repertorio, ed è descritta in ALBO-12 con
   le proprie righe di collaudo.

Le prime due si chiudono guardando come si comportano albi pretorio già in esercizio, la
seconda anche contro il regolamento dell'amministrazione. La terza si chiude quando si decide
se il meccanismo comune debba tenere un termine più fine del giorno civile. La quarta non si è
chiusa guardando la prassi ma sul testo vigente dell'art. 124 del TUEL, con l'art. 134 come
argomento interpretativo e non come disciplina dell'interruzione, ed è la sola
delle quattro che ha **ristretto** una transizione già dichiarata invece di limitarsi a
precisarne il titolare.

### Come si legge la colonna Stato

Tre valori: **da fare** (il requisito esiste come impegno, il codice no), **in corso** (il
codice e i test esistono ma non risultano verdi nella verifica continua), **fatto** (verde
nella verifica continua). Un requisito passa a "fatto" solo quando tutte le sue righe di
`collaudo.md` sono "fatto". Al 10 novembre 2026 è a **"da fare"** soltanto ALBO-07 (il
referto, che aspetta il contenuto da confermare). ALBO-15 (separazione dalla trasparenza) è
"fatto": le sue prove sono nella suite congiunta della trasparenza, righe T-168..T-169. Sono
**"in corso"**, per righe
che aspettano una funzione o una decisione:

- ALBO-04, ALBO-12, ALBO-22 e ALBO-27: le metà con la **durata propria** dell'atto, che non
  si costruisce finché un'amministrazione non dice di usarla;
- ALBO-12: anche la conservazione dell'originale accanto alla versione oscurata, rinviata il
  2026-10-30;
- ALBO-22 e ALBO-31: la parte del referto (ALBO-07);
- ALBO-34, ALBO-35 e ALBO-36: costruiti e provati dalle righe `A-` del catalogo, senza righe
  proprie con l'identificativo del requisito.

Tutti gli altri sono a **"fatto"**.
