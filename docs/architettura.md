# Architettura: quali parti fanno cosa

Questo documento è la mappa del plugin. Serve a capire, quando una modifica tocca un
file, **che cosa sta toccando**, anche senza leggere il PHP riga per riga.

> **Stato di questo documento: mappa costruita in parte.** Le due tabelle più sotto hanno
> una colonna che dice, riga per riga, se la parte esiste nel codice o è soltanto prevista.
> Il documento elenca anche le parti non costruite, perché serve a decidere dove va una
> modifica prima di scriverla; chi cerca oggi una parte segnata "no" non la trova, e non è un
> difetto.
>
> Da quando una parte esiste, il suo nome diventa il contratto: il codice usa quel nome, e
> se deve cambiare si aggiorna prima questo documento, nello stesso commit. Il codice sta in
> `includes/`, un file per parte.

Il plugin dipende da `conformita-core`, che fornisce i meccanismi comuni. L'albo gli
dichiara le **politiche**: cosa succede alla scadenza (`irraggiungibile`, cioè l'atto esce
dalla vista pubblica) e come si tratta l'indicizzazione (`vietata`).

**Che cosa succede se le politiche non sono dichiarate per intero.** Il meccanismo comune
parte normalmente: è un componente come gli altri e la sua attivazione non dipende da noi. È
la **registrazione della sezione** che viene rifiutata.

I casi in cui rifiuta sono quattro, e sono tutti quelli che oggi esistono davvero: una
politica non dichiarata o con un valore fuori dall'insieme ammesso, un identificativo di
sezione vuoto o con caratteri non ammessi, una sezione già registrata, e **il motore di
scadenza non avviato**. Quest'ultimo è l'unico controllo su un meccanismo, e non è un caso:
il motore era l'unico meccanismo comune quando la regola è nata. **Indicizzazione e battito
non vengono verificati alla registrazione**, perché non ci sono ancora: quando arriveranno,
se il loro mancato avvio dovrà bloccare la registrazione sarà una decisione da prendere
allora, non una cosa che il codice già fa. **Nemmeno il registro delle modifiche, che esiste,
si verifica alla registrazione**: la pubblicazione e il rimando in bozza controllano da sé,
prima di cominciare, che le sue voci si scrivano. **Nemmeno la consegna degli allegati,
che esiste, si verifica alla registrazione**: si verifica a ogni deposito, che si rifiuta
finché il server non risulta negare l'accesso diretto alla cartella dei documenti.

La conseguenza per l'albo è che senza registrazione riuscita non prosegue l'avvio: non
registra niente e non pubblica niente. Detto così e non come "il meccanismo comune non
parte", perché la differenza conta il giorno in cui si guarda un sito e si cerca di capire
chi non è partito.

## La vita di un atto

```
ATTO
 |
 +--> viene creato come bozza, anche incompleta
 |       la bozza si salva con dati mancanti: e' il passaggio a pubblicato
 |       che li pretende tutti. Documento principale [1..1] e allegati
 |       ulteriori [0..n], in cartella protetta
 |       [TipoContenutoAtto, core: ConsegnaAllegati]
 |
 +--> passa il controllo sui dati personali
 |       schermata con i casi di rivelazione indiretta, conferma esplicita
 |       eventuale versione oscurata accanto all'originale riservato
 |       [Passaggi, RiquadroPassaggi, Oscuramento]
 |
 +--> viene pubblicato
 |       il numero di repertorio viene assegnato ORA, in modo atomico;
 |       nel primo anno d'uso solo dopo che l'amministrazione ha
 |       dichiarato l'ultimo numero gia' usato
 |       voce nel registro: chi, cosa, quando
 |       [Passaggi, Repertorio, core: Registro]
 |
 +--> resta esposto fino alla data di fine
 |       visibile in elenco, scheda, ricerca; noindex su ogni pagina
 |       immodificabile: la rettifica e' un nuovo atto che rinvia a questo
 |       un'eccezione sola: l'allegato si sostituisce con la sua versione
 |       oscurata, senza far ripartire il termine (ALBO-12)
 |       [core: MotoreScadenza (filtro in lettura), core: Indicizzazione]
 |
 +--> conclude la pubblicazione alla scadenza, o e' tolto prima con motivo
 |       il cron di sistema porta lo stato a "pubblicazione conclusa"
 |       (ALBO-03); il filtro in lettura lo copre
 |       gia' dal primo istante anche se il cron e' fermo
 |       viene scattato il referto: fotografia immutabile
 |       IPOTESI DA CONFERMARE: il referto poggia sulla prassi
 |       [core: MotoreScadenza, Referto]
 |
 +--> l'indirizzo pubblico smette di rispondere, per chiunque
         l'albo dichiara la politica `irraggiungibile`: dopo la defissione
         quell'indirizzo non risponde piu' a nessuno sui percorsi pubblici,
         nemmeno a chi ha permessi. Non e' la politica `archivio`, che
         l'albo non dichiara
         [PoliticaAlbo]
 |
 +--> resta consultabile dall'amministrazione, e in futuro da un archivio riservato
         **funzione successiva, oggi non costruita**: un archivio amministrativo
         con permesso dedicato. Non cambia la riga sopra, perche' non fa tornare
         a rispondere l'indirizzo pubblico: e' una schermata di amministrazione,
         non una pagina del sito
         [da costruire]
```

## I passaggi fra le cinque situazioni

Il diagramma qui sopra racconta la vita di un atto come la vede chi lo consulta. Questo dice
**chi lo fa muovere**, ed è la decisione ALBO-22, chiusa il 2026-09-21 prima di costruire il
flusso di pubblicazione. La tabella completa, con le condizioni di ciascun passaggio e il
criterio con cui il disegno è stato scelto fra tre possibili, sta nella nota in
`requisiti.md`.

```
  (nuovo)  ---------------------------------->  BOZZA
         chi redige, senza condizioni: una bozza nasce
         anche incompleta

  BOZZA  ------------------------------------>  BOZZA
         chi redige, senza condizioni: una bozza si
         risalva tutte le volte che serve

  BOZZA  ------------------------------------>  IN VERIFICA
         chi redige, e solo se ci sono tutti i dati che
         la pubblicazione pretende, durata applicabile compresa

  IN VERIFICA  ------------------------------>  BOZZA
         chi pubblica, con motivazione obbligatoria.
         L'atto torna modificabile

  IN VERIFICA  ------------------------------>  PUBBLICATO
         chi pubblica, dopo la conferma esplicita del
         controllo sui dati personali. Tutto o niente

  PUBBLICATO  ------------------------------->  CONCLUSO
         il compito pianificato, alla scadenza.
         "Pubblicazione conclusa": la fine regolare.
         REGISTRAZIONE, NON INTERRUTTORE: l'atto era gia'
         invisibile dalla mezzanotte per opera del filtro
         in lettura, e se il compito non gira non cambia
         niente di cio' che il pubblico vede

  CONCLUSO  --------------------------------->  PUBBLICATO
         soltanto la proroga per disservizio, insieme
         alla fine nuova, se un giorno attestato cade
         nel periodo dell'atto (A-135)

  PUBBLICATO  ------------------------------->  DEFISSO
         chi pubblica, con motivazione, e soltanto su un
         atto NON ancora scaduto: su uno scaduto non c'e'
         niente da anticipare

  PUBBLICATO, CONCLUSO o DEFISSO  ------------>  ANNULLATO
         chi pubblica, con motivazione. L'atto conserva
         numero, stato e motivo

  VIETATO, e non per omissione:
    BOZZA --> PUBBLICATO              saltare la verifica
    PUBBLICATO --> BOZZA              tornare indietro, per chiunque e da
    PUBBLICATO --> IN VERIFICA        ogni ingresso, amministratore compreso
    BOZZA --> DEFISSO                 defiggere o annullare cio' che non
    BOZZA --> ANNULLATO               e' mai stato pubblicato
    IN VERIFICA --> DEFISSO
    IN VERIFICA --> ANNULLATO
    IN VERIFICA --> IN VERIFICA       modificare un atto in verifica
    PUBBLICATO --> PUBBLICATO         modificare un atto pubblicato
    DEFISSO --> tutto tranne ANNULLATO
    ANNULLATO --> qualsiasi cosa      e' terminale
    cancellare un atto PUBBLICATO, DEFISSO o ANNULLATO

    e in generale OGNI coppia che non compare fra i passaggi consentiti
    qui sopra: quell'elenco e' chiuso, e comprende l'unica permanenza
    nello stesso stato che sia lecita, cioe' il risalvataggio della
    bozza. Questo elenco di divieti nomina le coppie che qualcuno
    potrebbe credere permesse, non tutte quelle che restano
```

**Chi redige e chi pubblica possono essere la stessa persona**, se possiede entrambi i
permessi: i passaggi restano due e il controllo sui dati personali sta nel secondo. Un ente
che vuole due firme distinte ottiene esattamente quel comportamento non assegnando a nessuno
entrambi i permessi, con il meccanismo dei ruoli che il componente già possiede. È il motivo
per cui il disegno non impone la separazione: imporla avrebbe cablato qui una regola
organizzativa che cambia da ente a ente, e reso il componente inservibile dove una persona
sola fa tutto il lavoro.

**Un atto in verifica non è modificabile da nessuno.** Se va corretto torna in bozza con la
sua motivazione: quello che è stato verificato è quello che esce.

**La defissione anticipata non toglie l'atto dalla vista cambiandogli stato.** Gli riporta
indietro la data di fine pubblicazione, e l'atto sparisce per la ragione di sempre: il filtro
in lettura trova una data passata. Siccome la fine della pubblicazione e' un giorno civile e
la scadenza scatta dalla mezzanotte del giorno dopo, la data scritta e' quella del giorno
precedente a quello in cui la defissione viene disposta. Scrivere la data di oggi lascerebbe
l'atto visibile fino a stanotte, che e' l'errore che questa riga esiste per impedire. Il
diagramma dice come il passaggio avviene, non quando sia legittimo compierlo: quali cause
legittimino la defissione anticipata e' una sotto-decisione ancora aperta, descritta nella
nota in `requisiti.md`.

**L'annullamento cambia lo stato**, a differenza della defissione anticipata: l'annullato
e' lo stato `albo_annullato`, non pubblico, cosi' che la consegna dei documenti del
meccanismo comune li rifiuti da sola. La pagina pubblica dell'albo lo mostra lo stesso fino
alla scadenza, come avviso con data e motivo e senza documenti, e dalla scadenza lo tratta
come ogni altro atto scaduto. Scheda `implementazione/annullamento.md`.

**Una transizione rifiutata non lascia stati intermedi.** L'atto resta dov'era e la riga
nella banca dati non attraversa mai lo stato richiesto: nessuna riparazione tardiva, perché
uno stato corretto dopo il fatto è indistinguibile da uno stato mai scritto.

## Le parti del plugin

**Nove parti esistono oggi.** L'avvio, che dichiara la sezione e le sue politiche; il
tipo atto con i suoi due elenchi di voci; i permessi con il ruolo proprio e il meccanismo di
aggiornamento; la durata per tipo di atto; il repertorio con la sua schermata; i dati
dell'atto con il riquadro in cui si compilano; i documenti dell'atto con il loro riquadro; il
guardiano dei passaggi di stato, che porta una bozza completa in verifica e tiene fermi l'atto
in verifica e quello pubblicato; e i due passaggi che partono dalla verifica, il rimando in
bozza e la pubblicazione, con il loro riquadro. L'elenco dei dati mancanti lo chiamano il
passaggio in verifica e la pubblicazione; il repertorio lo chiama la pubblicazione. Le altre
parti sono previste e non costruite: la colonna a destra lo dice riga per riga, perché una tabella letta al
presente farebbe credere disponibili funzioni che nessuno ha ancora scritto.

**Il tipo atto esiste e non è pubblico**, e le due cose vanno lette insieme. Un atto si
crea e si salva in bozza dall'amministrazione, e da chi pubblica si porta a pubblicato; ma il
suo indirizzo non risponde a nessuno, il tipo è fuori dalla ricerca interna e dalla mappa per
i motori, e non ha nessuna rotta nell'interfaccia per programmi. **Un atto pubblicato oggi non
si vede dal pubblico**: manca la pagina pubblica, e con lei il blocco dei motori di ricerca
che le serve. Ne discende un vincolo di rilascio: nessuna versione si rilascia con la
pubblicazione aperta e la pagina pubblica assente, perché la data di inizio farebbe correre un
termine di legge su un atto che nessuno vede.

| Parte prevista | Responsabilità | Requisiti | Esiste oggi |
|---|---|---|---|
| `TipoAtto` | Registra il tipo di contenuto dell'atto attraverso il meccanismo comune, dentro la sezione dell'albo, e con esso i due elenchi di voci per il tipo di atto e per l'organo. Dichiara esplicitamente l'esposizione per programmi, oggi spenta, e tiene il tipo visibile in amministrazione e non interrogabile dal pubblico. **Non registra ancora i campi dell'atto e non li valida**: quello arriva con la schermata di compilazione | base di ALBO-01 | **sì** |
| `Permessi` | Insiemi di permessi del tipo, ruoli propri del componente per chi pubblica e per chi redige soltanto, assegnazione additiva e ripetibile, avviso quando nessun ruolo li possiede. I nomi dei permessi non li sceglie: li chiede al meccanismo comune, che li ricava dall'identificativo del tipo | ALBO-23, ALBO-25, ALBO-26 | **sì** |
| `ScadutiRiservati` | Lo scaduto in amministrazione: chi non consulta e non pubblica non apre, non legge e non cancella un atto la cui fine è passata, né i suoi documenti, e non lo trova nell'elenco degli atti, né nei numeri in cima all'elenco. La scadenza è quella del meccanismo comune, letta nell'istante | ALBO-34 | **sì** |
| `Durate` | Configura, valida e legge la durata di ciascun tipo di atto: giorni, origine (norma o scelta dell'amministrazione) ed estremi della norma, in un solo dato attaccato alla voce dell'elenco dei tipi. Valida al salvataggio e a ogni lettura, così che una durata scritta di lato e malformata valga come assente. Mostra la durata nell'elenco dei tipi. La pubblicazione la legge nell'istante in cui avviene, e senza durata valida si rifiuta. **Non gestisce la durata propria dell'atto** | parte di configurazione di ALBO-04 | **sì** |
| `Lettura` | Le letture della banca dati da cui dipende una decisione: un elenco, anche vuoto, solo se la banca dati ha risposto e ogni riga ha le colonne attese, nulla altrimenti, così che chi decide distingua la riga assente dalla risposta mancata | ALBO-22, ALBO-08 | **sì** |
| `Installazione` | Confronta la versione memorizzata sul sito con quella del codice e, se differiscono, rifà il lavoro di installazione. È il motivo per cui un permesso nuovo arriva anche ai siti già installati, dove nessuna attivazione avviene | ALBO-24 | **sì** |
| `ChiusuraPubblicazione` | Guardiano dei passaggi di stato, con l'elenco chiuso dei passaggi consentiti. Da una bozza si va in verifica solo se chi invia può modificare l'atto e non manca nessun dato; un atto nuovo nasce in bozza. Su un atto in verifica, pubblicato, defisso o annullato ogni scrittura si ferma prima di cominciare, e cestino e cancellazione sono negati. La pubblicazione, il rimando in bozza, la defissione anticipata e l'annullamento passano solo con il **gettone** del passaggio in corso, che `Passaggi` mette nella scrittura e che si consuma alla prima domanda; vale per quell'atto e per i campi che la scrittura deve cambiare, e tutto il resto della riga torna com'era. Sotto WordPress una **barriera** guarda l'istruzione che scrive la riga di un atto, e ferma le funzioni che non passano da `wp_insert_post` (`wp_publish_post()`, `set_post_type()`, la pubblicazione programmata); metadati e voci di un atto fermo non cambiano dalle interfacce di WordPress. Una scrittura vagliata vale solo per lo stato da cui il vaglio è partito, e l'istruzione scrive solo se la riga ha ancora quello stato: se un'altra richiesta l'ha cambiata intanto, la richiesta si ferma prima degli annunci. Allo stesso modo ogni istruzione che scrive un dato o una voce di un atto scrive solo se l'atto, in quell'istante, non è in verifica, pubblicato, defisso né annullato. Le modifiche della tabella dei contenuti su molti contenuti insieme saltano gli atti fermi, e se scrivono stato o tipo ogni atto. Una lettura da cui dipende la decisione che non risponde ferma la richiesta. La programmazione resta negata sempre (ALBO-27) | ALBO-09, per la parte dell'atto pubblicato che non si modifica; ALBO-22 | **sì** |
| `DocumentiFermi` | I documenti di un atto in verifica, pubblicato, defisso o annullato restano quelli pubblicati: il principale, gli allegati indicati dai dati dell'atto e le versioni sostituite da un oscuramento. Non si cancellano e non vanno nel cestino; non cambiano atto, stato, tipo né tipo di file, nemmeno con l'azione della libreria dei media che stacca e aggancia, con `wp_publish_post()`, con `set_post_type()` o con un'altra scrittura nella forma di `$wpdb->update()`; non cambiano il file a cui puntano, la marca, l'impronta, la dimensione e il deposito del meccanismo comune, e il segno della sostituzione resta, anche scrivendo le chiavi in un'altra forma. Le letture sono della banca dati, e una che non risponde ferma la scrittura. Un figlio dell'atto che nessun dato indica si toglie come prima; titolo e descrizione restano modificabili | ALBO-09, per i documenti; ALBO-10; ALBO-12 | **sì** |
| `DatiAtto`, `SchedaAtto` | Tipo di atto, organo, data di adozione e numero proprio: il riquadro **Dati dell'atto** in cui si compilano senza preselezione, il salvataggio che valida ogni dato da solo, la lettura che tratta come assente un dato malformato, l'elenco dei dati mancanti per nome e la guardia che impedisce a chi redige di creare voci nuove negli elenchi. **L'elenco dei dati mancanti non è ancora chiamato da nessuno**: lo chiamerà il passaggio in verifica | base di ALBO-01 | **sì** |
| Controllo campo per campo prima della pubblicazione | Il passaggio in verifica e la pubblicazione che rifiutano un atto incompleto, nominando il dato che manca; alla pubblicazione la durata mancante si nomina come data di fine non calcolabile | ALBO-01, ALBO-02 | **sì** |
| `DocumentiAtto`, `SchedaDocumenti` | Il documento principale, uno e uno solo, e gli allegati ulteriori in ordine di deposito, depositati dal meccanismo comune nella sua cartella protetta con l'impronta. Si caricano e si tolgono solo in bozza, dal riquadro **Documenti dell'atto**; dopo la pubblicazione un documento cambia solo con la sostituzione per oscuramento, che lascia la versione uscente all'atto: il punto pubblico di consegna serve soltanto i documenti indicati dai dati dell'atto, condizione che l'albo dichiara al meccanismo comune, e in amministrazione la versione sostituita la apre solo chi consulta o pubblica; il principale sostituito sparisce con il suo file. La lettura tratta come assente un documento che non è di quell'atto, non è stato depositato dal meccanismo comune o è nel cestino. Si governano con i permessi dell'atto, non si cancellano per altra via che il riquadro, non compaiono nella libreria dei media e se ne vanno con l'atto mai pubblicato che li porta. **Il blocco in verifica e dopo la pubblicazione arriva con i passaggi di stato**; deposito e rimozione toccano gli allegati solo se il dato dell'atto che li elenca è cambiato davvero | base di ALBO-01 | **sì** |
| `Avvio` | Verifica che il meccanismo comune sia caricato e compatibile, poi gli dichiara la sezione dell'albo con le due politiche per intero: indicizzazione `vietata`, scadenza `irraggiungibile`. Non chiude nessun requisito da sola: è il piano su cui ALBO-05 e ALBO-06 poggeranno. Se una qualsiasi delle tre condizioni non regge il componente resta attivo e inerte e lo segnala in bacheca, tranne nel caso della versione incompatibile, in cui è il meccanismo comune a disattivarlo | base di ALBO-05, ALBO-06 | **sì** |
| Durata propria dell'atto | La durata più breve di quella del tipo, scelta per il singolo atto dove l'origine è dell'amministrazione, con motivazione. La parte di configurazione per tipo esiste ed è `Durate`, qui sopra | ALBO-04 | no |
| `Repertorio` | Assegna il numero progressivo annuale, una volta per atto, con un incremento atomico e due vincoli della banca dati che rendono impossibili il numero doppio e il secondo numero allo stesso atto. Nel primo anno d'uso non assegna niente finché l'amministrazione non dichiara l'ultimo numero già usato, e blocca la dichiarazione al primo numero assegnato. Offre la schermata della dichiarazione a chi pubblica. Lo chiama la pubblicazione, **prima** di aprire la transazione: il numero preso resta dell'atto anche se la pubblicazione fallisce. Usa il numero solo se la lettura risponde con un intero del contatore | ALBO-08 | **sì** |
| `Passaggi`, `RiquadroPassaggi` | I due passaggi che partono da un atto in verifica, dal riquadro **Pubblicazione** della schermata e dalle funzioni `albo_pretorio_pubblica()` e `albo_pretorio_rimanda_in_bozza()`, l'annullamento di un atto pubblicato o defisso, dallo stesso riquadro e da `albo_pretorio_annulla()`, la sostituzione di un documento di un atto pubblicato e non scaduto con la sua versione oscurata, da `albo_pretorio_oscura()`, con il permesso di pubblicare, e la defissione anticipata di un atto pubblicato e non scaduto, dallo stesso riquadro e da `albo_pretorio_defiggi()`, con una delle quattro cause dell'elenco chiuso e la data di fine riportata al giorno prima; tutti e due con il permesso `defissione atti` e il motivo obbligatorio scritto nel registro. Il rimando pretende il motivo e lo scrive nel registro. La pubblicazione pretende la conferma sui dati personali, rifiuta una data di inizio futura, ricontrolla i dati e la durata, prende il numero e poi, dentro una transazione della banca dati, scrive stato, date e voce della conferma: se un pezzo fallisce annulla tutto. Per tutto il passaggio l'atto è fermo, e prima di chiudere la transazione riga, dati, voci e documenti si rileggono e si confrontano con la partenza. Rifiuta di cominciare se le tabelle dell'atto, delle sue voci o del registro non conoscono le transazioni. Apre la transazione solo se la banca dati dice con certezza se la scrittura automatica è accesa o spenta, e rifiuta altrimenti, o se la banca dati non apre, prima di qualunque scrittura. Se una lettura dell'atto da confrontare non risponde, rifiuta. Un passaggio alla volta: mentre uno è in corso nessun altro comincia, e fra richieste diverse la riga dell'atto si blocca all'apertura della transazione e l'atto si rilegge, rifiutando se non è più quello controllato; un rifiuto o un'eccezione in quel momento annullano come quelli delle scritture. Dopo un annullamento svuota la memoria per intero, e se la banca dati non conferma l'annullamento lo dice. All'inizio, e dopo un passaggio riuscito quando il passaggio è già chiuso, svuota la memoria dell'atto e dei conteggi delle sue voci, anche se chi chiama l'aveva sospesa | ALBO-11, ALBO-22, ALBO-27, parte di ALBO-01, ALBO-02, ALBO-08 | **sì** |
| `Oscuramento` | Gestisce la coppia versione oscurata pubblica / originale riservato | ALBO-12 | no |
| `PaginaPubblica`, `VistaPubblica` | La pagina pubblica dell'albo, dal codice breve `[albo_pretorio]`: elenco degli atti in tabella, scheda e ricerca con markup e foglio di stile propri, che non usano classi né aiuti del tema; risposta "non trovata" per ogni atto non in pubblicazione, divieto ai motori e alle memorie. `vista()`, chiamata dai temi con `albo_pretorio_vista_corrente()`, dice se la richiesta è la pagina dell'albo e il numero e il tipo dell'atto della scheda aperta, mai l'oggetto. Limiti dichiarati: stili sovrascritti dal tema, documenti dell'ente. I documenti della scheda e il loro conteggio nell'elenco si leggono dalla banca dati e non dalla memoria: se la lettura non risponde la pagina lo dice (A-326, A-327) | ALBO-06, ALBO-16, ALBO-28 | **sì** |
| `AmministrazioniOspitate`, `SchermataAmministrazioniOspitate` | L'elenco configurato delle amministrazioni che pubblicano su questo albo, dalla schermata **Amministrazioni ospitate**, con un numero per voce che non cambia e non si riusa; la scelta senza preselezione nel riquadro dell'atto quando l'elenco non è vuoto, pretesa al passaggio in verifica e di nuovo alla pubblicazione; il nome fissato nella voce di conferma del registro e mostrato da `VistaPubblica` e dalla consultazione riservata. Nessun ruolo e nessun permesso proprio | ALBO-29 | **sì** |
| `Proroga`, `SchermataProroga` | La proroga per disservizio, dalla schermata **Proroga per disservizio** e dalla funzione `albo_pretorio_proroga()`. `Proroga` calcola, per ogni atto pubblicato, i giorni sotto soglia caduti nel suo periodo e la fine nuova; `Passaggi` la dispone come un terzo passaggio, con la stessa transazione e le stesse difese, su tutti gli atti toccati o su nessuno. Ogni giorno attestato ha nel registro una voce con una chiave unica. È l'unico modo in cui la fine di un atto pubblicato va avanti | ALBO-31 | **sì** |
| `Festivi`, `SchermataFestivi` | La scelta dell'amministrazione sulla fine che cade in un giorno festivo, dalla schermata **Giorni festivi**: norma, due scelte senza preselezione con i loro effetti, elenco dei festivi in una sola opzione con chi l'ha salvata. `Passaggi` e `Proroga` fanno slittare la fine calcolata al primo giorno non festivo quando la scelta lo dice, e si rifiutano finché la scelta manca; la fine calcolata e i festivi saltati vanno nel registro. La proposta delle feste nazionali sta nel file di dati `dati/feste-nazionali.txt` | ALBO-32 | **sì** |
| `DatiProcedimento`, `SchermataDatiProcedimento` | La scelta dell'amministrazione, dato per dato, se chiedere e mostrare responsabile del procedimento, ufficio e richiedente, dalla schermata **Dati del procedimento**: norma, due scelte per dato senza preselezione con i loro effetti, elenchi di responsabili e uffici in una sola opzione con chi l'ha salvata. `SchedaAtto` mostra i campi in uso; i dati sull'atto sono testo e si conservano qualunque sia la scelta; `Passaggi` li copia nella voce di conferma. `da_mostrare()` è ciò che userà la scheda pubblica | ALBO-33 | **sì** |
| `Storico`, `SchermataStorico`, `CopieStorico`, `SchermataCopie` | Lo storico pubblico separato dall'albo: la seconda sezione del meccanismo comune, con la politica dell'albo, e il tipo della copia oscurata, chiuso a tutti e senza interfaccia di WordPress; la scelta dell'amministrazione dalla schermata **Storico pubblico**, con norma, due scelte senza preselezione e gli anni di ogni copia, scritta nel registro. Se il meccanismo comune rifiuta la seconda sezione, lo storico resta fermo e l'albo lavora. Ingresso e uscita delle copie in `CopieStorico` e `SchermataCopie`: il collegamento dalla consultazione degli scaduti, il modulo con il documento oscurato, l'oggetto e la conferma, l'elenco con il modulo per togliere. La pagina pubblica è il terzo passo della scheda `storico-pubblico.md` | ALBO-36 | in parte |
| `PaginaStorico`, `VistaStorico` | La pagina pubblica dello storico, dal codice breve `[albo_pretorio_storico]` su una pagina diversa da quella dell'albo: avviso che sono copie oscurate, elenco in tabella, scheda con il documento oscurato dal punto di consegna; "non trovata" per ogni copia che non si mostra; le regole della risposta dell'albo (divieto ai motori e alle memorie, fuori dalla mappa del sito). Spento lo storico, niente | ALBO-36 | **sì** |
| `NomeScaricato` | Il nome proposto alla consegna del documento, calcolato a ogni consegna da numero di repertorio e date effettive, senza oggetto e senza nome originale; il posto del documento si legge dalla banca dati e non dalla memoria (A-326). Il tipo lo dichiara al meccanismo comune (`nome_scaricato`, interfaccia `1.8.0`), che lo controlla e in caso di dubbio usa un nome neutro. Non tocca il contenuto | ALBO-30 | **sì** |
| `Referto` | Alla defissione congela la fotografia dell'esposizione (numero, date effettive, impronta del file, autore) e la rende ristampabile. Dopo una defissione anticipata riporta la dichiarazione dell'amministrazione sull'effetto della rimozione, o la sua assenza; resa dopo, la aggiunge come appendice senza riscrivere la fotografia. **Ipotesi da confermare**, unita' di lavoro bloccata dalla conferma | ALBO-07 | no |
| `IndiziAccessibilita` | Esamina il file di ogni documento quando si apre il riquadro **Documenti dell'atto**, in ogni stato, e mostra gli indizi di inaccessibilità: niente struttura per le tecnologie assistive, aspetto di scansione, titolo o lingua mancanti. Apre anche i blocchi compressi di oggetti e metadati, con un tetto di lettura; un file cifrato, troppo grande o non PDF risulta "non controllato" con il motivo. Detto come indizio: la pubblicazione non ne dipende. Non salva niente | ALBO-13 | **sì** |
| `Ricerca` | Elenco pubblico, filtri per tipo, organo, date e testo, navigabili da tastiera | ALBO-14, ALBO-16 | no |
| `Esportazione`, `SchermataEsportazione` | L'archivio ZIP di un anno del registro per la conservazione, dalla schermata **Esportazione** e dalla funzione `albo_pretorio_esporta_anno()`, per chi consulta gli scaduti: `atti.json` con dati, documenti e storia di ogni atto numerato, `atti.csv` come indice, i documenti con il nome di ALBO-30 e le versioni sostituite, `impronte.sha256`. Ogni lettura che non risponde e ogni documento che non ha più l'impronta del deposito ferma l'esportazione; ogni esportazione è una voce di registro. `albo_pretorio_leggi_esportazione()` la rilegge controllando le impronte. Non è un pacchetto di versamento e non reimporta | ALBO-17 | **sì** |

## Cosa arriva da conformita-core

**Tre meccanismi esistono oggi: il filtro di scadenza a ogni lettura, la consegna degli
allegati e il registro delle modifiche.** Gli altri quattro sono pianificati e non costruiti, e la colonna a destra lo dice riga per riga. Elencarli al
presente farebbe credere disponibili funzioni che nessuno ha ancora scritto, ed e' il modo
in cui un documento diventa piu' pericoloso della sua assenza.

**Il motore di scadenza va contato per meta'**, ed e' la distinzione che conta di piu' in
questa tabella. Il **filtro a ogni lettura** esiste ed e' quello da cui dipende la
conformita': un atto scaduto non compare, anche se nessun compito pianificato ha mai girato.
Il **compito pianificato** che porta lo stato memorizzato a "pubblicazione conclusa" esiste
dall'interfaccia `1.15.0` del componente comune, e l'albo lo usa dalla `1.17.0`.
L'avviso quando il battito invecchia (ALBO-19) e' dell'albo: schermata **Controllo del
compito orario**.

| Meccanismo di core | Cosa fa per l'albo | Requisiti | Esiste oggi |
|---|---|---|---|
| **Filtro di scadenza a ogni lettura** | A ogni richiesta pubblica l'atto scaduto non compare su nessuno dei percorsi coperti, anche se nessun compito pianificato ha mai girato. È la parte da cui dipende la conformità | ALBO-05, ALBO-18, ALBO-21 | **sì** |
| **Compito pianificato di aggiornamento** | Ogni ora, chiamato dal cron di sistema, porta a "pubblicazione conclusa" gli atti pubblicati con la fine passata, 500 per giro; il componente comune scrive da sé la voce di rimozione nel registro. La sua assenza non rende visibile un atto scaduto, perché la visibilità dipende dal filtro qui sopra e non da questo, e dall'interfaccia `1.17.0` il filtro tratta il concluso come uno scaduto (A-355) | ALBO-03 | **sì** |
| Battito di controllo | Il componente comune scrive il battito a ogni esecuzione riuscita; l'albo lo guarda a ogni richiesta e, oltre la soglia scelta dall'amministrazione, manda un messaggio di posta ai destinatari e lo dice in bacheca a chi pubblica | ALBO-19 | **sì** |
| **Consegna allegati** | I file stanno in cartella protetta, il deposito si rifiuta finché il server non risulta negare l'accesso diretto, e si scaricano solo da un punto di consegna che rifà i controlli a ogni richiesta. L'albo la usa dall'interfaccia `1.3.0` | ALBO-05, ALBO-18, ALBO-20 | **sì** |
| **Registro delle modifiche** | Log solo in aggiunta: chi, cosa, quando, perché. Le voci dei passaggi di stato le scrive da sé; l'albo aggiunge quelle che solo lui conosce. L'albo lo usa dall'interfaccia `1.4.0` | ALBO-10 | **sì** |
| Controllo indicizzazione | Applica la politica dichiarata: noindex e fuori sitemap | ALBO-06 | no, pianificato |
| Separazione delle esposizioni | Lo stesso documento può stare anche in trasparenza con regole sue: una copia per sezione, ciascuna con il suo ciclo di vita | ALBO-15 | no, pianificato |

## Il confine tra albo e core, in una frase

Se una cosa serve anche alla trasparenza ma con regola diversa, sta in core come
meccanismo e l'albo dichiara la sua regola. Se una cosa esiste solo per l'albo
(repertorio, referto, controllo preventivo), sta qui.
