# Schede di implementazione

Una scheda per ogni funzione realizzata, con lo stesso nome della funzione. Risponde alla
domanda che ci si fa prima di modificare qualcosa: **com'è fatta davvero questa parte, cosa
fa e cosa deliberatamente non fa, e quali test la sorvegliano.**

Ogni scheda si scrive **prima** di toccare il codice, come piano, e si aggiorna a lavoro
finito con com'è andata davvero. Contiene: quali file tocca e perché, quale requisito serve,
il percorso di chi usa il sito, i dati letti e scritti, i permessi coinvolti, i modi di
guasto previsti, i test aggiunti con il riferimento a `collaudo.md`, cosa non implementa, e
come si prova la funzione su un'installazione reale dopo il rilascio.

Schede presenti:

- [`avvio-e-politiche.md`](avvio-e-politiche.md): avvio del componente, controllo di
  compatibilità con il meccanismo comune, registrazione della sezione e dichiarazione delle
  due politiche. Righe di collaudo A-01..A-10.
- [`tipo-atto-permessi-e-chiusura.md`](tipo-atto-permessi-e-chiusura.md): il tipo di
  contenuto atto, i due elenchi di voci, i permessi, il ruolo proprio del componente e lo
  sbarramento che tiene chiusa la pubblicazione. Righe di collaudo A-11..A-47.
- [`durate-per-tipo.md`](durate-per-tipo.md): la durata di pubblicazione di ciascun tipo di
  atto, con la sua origine. Righe di collaudo A-48..A-57.
- [`repertorio.md`](repertorio.md): il numero progressivo annuale, la partenza dichiarata e
  la schermata della numerazione. Righe di collaudo A-58..A-68.
- [`dati-dell-atto.md`](dati-dell-atto.md): tipo di atto, organo, data di adozione e numero
  proprio, il riquadro in cui si compilano e l'elenco dei dati mancanti. Righe di collaudo
  A-69..A-76.
- [`documenti-dell-atto.md`](documenti-dell-atto.md): il documento principale e gli allegati
  ulteriori, depositati dal meccanismo comune, il riquadro da cui si caricano e i permessi
  con cui si governano. Righe di collaudo A-77..A-84.
- [`passaggio-in-verifica.md`](passaggio-in-verifica.md): la prima parte del flusso di
  pubblicazione, cioè bozza, passaggio in verifica e blocco dell'atto in verifica. Righe di
  collaudo A-85..A-92.
- [`pubblicazione.md`](pubblicazione.md): la seconda parte del flusso, cioè rimando in bozza
  con motivazione e pubblicazione con la conferma sui dati personali, le date e il numero,
  tutto o niente. Righe di collaudo A-93..A-110.
- [`proroga-per-disservizio.md`](proroga-per-disservizio.md): la proroga degli atti in
  pubblicazione dopo un disservizio, con attestazione obbligatoria e tutto o niente su più
  atti. Righe di collaudo A-127..A-138 e A-147..A-155.
- [`slittamento-ai-festivi.md`](slittamento-ai-festivi.md): la scelta dell'amministrazione
  sulla fine che cade in un giorno festivo, l'elenco dei festivi e lo slittamento nella
  pubblicazione e nella proroga. Righe di collaudo A-139..A-143 e A-156..A-164.
- [`dati-del-procedimento.md`](dati-del-procedimento.md): la scelta dell'amministrazione su
  responsabile del procedimento, ufficio e richiedente, gli elenchi da cui si scelgono e la
  loro copia nel registro alla pubblicazione. Righe di collaudo A-144..A-146 e A-165..A-173.
- [`scaduti-invisibili.md`](scaduti-invisibili.md): l'atto scaduto non si vede su nessuna
  strada del sito pubblico, per nessuno e senza impostazioni, atti importati compresi. Righe
  di collaudo A-175..A-179.
- [`consultazione-riservata.md`](consultazione-riservata.md): la schermata "Atti scaduti"
  dell'amministrazione, il permesso apposito e i documenti in sola lettura. Righe di collaudo
  A-180..A-185.
- [`importazione-a-secco.md`](importazione-a-secco.md): la lettura del backup del plugin
  "Albo Pretorio On line" e il rapporto di cosa si porterebbe, senza scrivere niente. Righe
  di collaudo A-186..A-194.
- [`importazione-vera.md`](importazione-vera.md): la scrittura degli atti di Albo Pretorio On line
  dopo il rapporto, a blocchi, tutto o niente per atto e senza doppioni. Righe di collaudo
  A-210..A-217.
- [`pagina-pubblica.md`](pagina-pubblica.md): la pagina pubblica dell'albo con il codice breve
  `[albo_pretorio]`: elenco, scheda, ricerca, divieto ai motori, accessibilità del codice
  prodotto. Righe di collaudo A-195..A-209.
- [`elenco-in-tabella.md`](elenco-in-tabella.md): l'elenco degli atti in tabella, che su
  schermo stretto diventa un riquadro per atto, le date separate nella scheda e la funzione
  `albo_pretorio_vista_corrente()` per i temi. Righe di collaudo A-195, A-196, A-203 riviste,
  A-218 e A-219 nuove.
- [`vecchi-indirizzi.md`](vecchi-indirizzi.md): il codice breve `[Albo]` e gli indirizzi di
  scheda, stampa e documenti di Albo Pretorio On line dopo il passaggio, e la convivenza dei
  due plugin. Righe di collaudo A-220..A-223.
- [`annullamento.md`](annullamento.md): l'annullamento di un atto pubblicato, con il motivo
  nel registro, il permesso apposito, l'avviso pubblico fino alla scadenza senza documenti e
  l'annullato nella consultazione riservata. Righe di collaudo A-224..A-230.
- [`importazione-annullati.md`](importazione-annullati.md): gli atti annullati in Albo
  Pretorio On line arrivano annullati, con data e motivo di là, anche quelli ancora in
  pubblicazione. Righe di collaudo A-231..A-234.
- [`defissione-anticipata.md`](defissione-anticipata.md): la defissione anticipata di un atto
  pubblicato per una delle quattro cause dell'elenco, con la data di fine riportata al giorno
  prima, lo stato defisso e l'annullamento che parte anche da defisso. Righe di collaudo
  A-235..A-242.
- [`effetto-rimozione.md`](effetto-rimozione.md): dopo una defissione anticipata,
  l'amministrazione dichiara una volta sola se la pubblicazione vale per il periodo
  trascorso o va rifatta, senza valore preselezionato. Righe di collaudo A-243..A-248.
- [`amministrazioni-ospitate.md`](amministrazioni-ospitate.md): l'elenco delle
  amministrazioni per cui l'albo pubblica, la scelta senza preselezione sull'atto quando
  l'elenco ha voci, e il nome fissato alla pubblicazione e mostrato al pubblico. Righe di
  collaudo A-249..A-256 e A-260.
- [`nome-del-file-e-memorie.md`](nome-del-file-e-memorie.md): il nome del file scaricato, con
  numero di registro e date di pubblicazione e senza oggetto né nome originale, e la prova che
  nessuna memoria di pagina conserva una risposta dell'albo. Righe di collaudo A-257..A-259.
- [`storico-pubblico.md`](storico-pubblico.md): lo storico pubblico separato dall'albo, spento
  finché l'amministrazione non lo accende con gli anni di ogni copia, con il permesso apposito,
  la copia oscurata come contenuto distinto e il piano in tre passi. Righe di collaudo
  A-261..A-265 per il primo passo.
- [`testi-delle-schermate.md`](testi-delle-schermate.md): frasi ed etichette corrette perché
  dicessero il vero e dicessero all'addetto cosa fare, e l'avviso nel riquadro di invio di WordPress. Righe di
  collaudo A-280..A-285.
- [`ruolo-del-redattore.md`](ruolo-del-redattore.md): il secondo ruolo proprio, per chi
  prepara gli atti senza pubblicarli, che nasce una volta sola. Righe di collaudo A-286..A-289.
- [`esportazione.md`](esportazione.md): l'archivio di un anno del registro per la
  conservazione, con dati, documenti, versioni sostituite, storia e impronte, e la sua
  rilettura. Righe di collaudo A-308..A-311.
- [`documenti-fermi.md`](documenti-fermi.md): i documenti di un atto in verifica, pubblicato,
  tolto o annullato non si cancellano, non si staccano dall'atto e non cambiano file, nemmeno
  dalla libreria dei media; titolo e descrizione restano modificabili. Righe di collaudo
  A-317..A-325.
- [`memoria-dei-dati.md`](memoria-dei-dati.md): dopo un oscuramento la scheda pubblica, il
  conteggio dell'elenco e il nome del file leggono i documenti dalla banca dati e non da una
  memoria rimasta ai dati di prima. Righe di collaudo A-326..A-327.
- [`pubblicazione-conclusa.md`](pubblicazione-conclusa.md): il compito alla scadenza porta
  ogni atto finito regolarmente a "Pubblicazione conclusa", senza cambiare niente di quello
  che vede il pubblico; proroga, storico, consultazione riservata e annullamento lo
  riconoscono. Righe di collaudo A-349..A-357.
- [`controllo-del-compito.md`](controllo-del-compito.md): quando il compito orario non gira
  oltre la soglia scelta dall'amministrazione, un messaggio di posta ai destinatari indicati e
  un avviso in bacheca a chi pubblica. Righe di collaudo A-358..A-363.
- [`backup-grandi.md`](backup-grandi.md): un backup che non si legge nel tempo di una
  richiesta. Prima la lettura che si ferma con un messaggio (A-347), poi la preparazione che
  calcola le impronte una volta, a blocchi, e le ricorda per il rapporto, l'avvio e i blocchi
  dell'importazione. Righe di collaudo A-364..A-369.
- [`importazione-dal-sito.md`](importazione-dal-sito.md): l'importazione da "Albo Pretorio
  On line" installato sullo stesso sito, leggendo direttamente le sue tabelle e la sua
  cartella dei documenti, senza backup. Righe di collaudo A-372..A-376, più A-383..A-385
  (nomi con la barra rovescia, file che non si leggono).
- [`continua-da-solo.md`](continua-da-solo.md): l'importazione che va avanti un blocco
  dopo l'altro senza clic, con "Fermati" e "Interrompi" sempre disponibili. Righe di collaudo
  A-377 e A-378.
- [`stati-a-scadenza.md`](stati-a-scadenza.md): il tolto dall'albo e l'annullato dichiarati
  al componente comune come stati a scadenza, così che passata la fine nessuna strada li
  mostri, anche sul tipo aperto da un altro componente. Righe di collaudo A-236 e A-370.
- [`verifica-protezione.md`](verifica-protezione.md): il riquadro "Protezione dei documenti"
  nella schermata dell'importazione, con l'ultimo esito, i passi veri e il pulsante "Rifai la
  verifica"; il messaggio dell'avvio non manda più a una schermata che non esiste. Riga di
  collaudo A-379.
- [`documenti-firmati.md`](documenti-firmati.md): i documenti firmati `.p7m` ammessi nel
  deposito dei documenti dell'atto, solo per l'albo; il rifiuto per tipo spiegato
  nell'importazione. Righe di collaudo A-381 e A-382.
