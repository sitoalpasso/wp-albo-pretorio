# Backup grandi e tempo della richiesta

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: passo 1 e passo 2 fatti.** Correttezza dei meccanismi di ALBO-35. Righe di
collaudo A-347 (passo 1) e A-364..A-369 (passo 2).

## In tre paragrafi

**Cosa costruiamo.** Per leggere un backup l'albo calcola l'impronta di ogni file
dell'archivio. In più calcola l'impronta dell'archivio intero, che serve a riconoscere lo stesso
backup da una richiesta all'altra. Con un archivio di qualche gigabyte questi conti richiedono
più tempo di quello che il server concede a una richiesta. Il server allora interrompe la
pagina a metà, senza un messaggio, e chi importa non sa che cosa è successo. Il conto si rifà
a ogni passo: nel rapporto a secco, all'avvio e a ogni blocco dell'importazione vera. Il
lavoro ha due passi. Il primo, in questa scheda già fatto, fa sì che la lettura si fermi da
sola prima del limite e dica che cosa fare. Il secondo, fatto dopo, toglie il problema: le
impronte si calcolano una volta sola, a blocchi, e si riusano.

**Come la costruiamo (passo 1).** La schermata dell'importazione conosce il tempo che il
server concede a una richiesta. La lettura del backup ne riceve i tre quarti, contati da
quando la richiesta è arrivata; il quarto che resta serve al rapporto e alla pagina. La
lettura guarda l'orologio prima di ogni voce dell'archivio, dopo ogni pezzo letto e mentre
legge il file SQL. Se il tempo è finito si ferma e risponde con un messaggio: quante voci
aveva letto, che non ha scritto niente, che va alzato il tempo massimo di esecuzione di PHP
(`max_execution_time`). Lo stesso vale per l'impronta dell'archivio intero, che ora si legge a
pezzi invece che tutta d'un colpo. Quando il server non pone limiti, non cambia niente.

**Come si prova che funziona, e come si prova che il test è vero.** Un archivio da gigabyte in
una prova non serve: basta una richiesta arrivata cento secondi prima con un limite di trenta,
così il tempo della lettura è già finito. Il limite si fissa per le prove senza toccare
`max_execution_time`, che armerebbe davvero il limite del processo delle prove. Si prova ogni
strada: l'impronta dell'archivio, il rapporto, l'avvio, un blocco. Accanto a ciascuna c'è il
controllo positivo, la stessa strada in tempo. I guasti introdotti a mano sono nella tabella in
fondo.

## I nove punti

### 1. File che si pensa di creare o modificare

- `includes/class-lettore-backup.php`: la scadenza della lettura, il controllo del tempo,
  l'errore del tempo, l'impronta di un file intero letta a pezzi.
- `includes/class-schermata-importazione.php`: la scadenza della lettura, ricavata dal tempo
  concesso alla richiesta, passata al rapporto e al modulo dell'importazione.
- `includes/class-importazione.php`: avvio e blocchi leggono con la stessa scadenza.
- `tests/ImportazioneVeraTest.php`: A-347.

### 2. Requisito servito

Nessun requisito nuovo. È la correttezza dell'importazione (ALBO-35) con un backup grande.

### 3. Il percorso di chi usa il sito

Con un backup che sta nel tempo, niente cambia. Con uno che non ci sta, al posto di una pagina
interrotta compare il messaggio. Chi gestisce il sito alza il limite, o lo chiede a chi
gestisce il server, e riprova. Finché non c'è il passo 2 questa resta l'unica strada per un
backup molto grande.

### 4. Dati letti e scritti

Nessuno nuovo. La lettura continua a non scrivere niente.

### 5. Permessi coinvolti

Nessuno nuovo.

### 6. Modi di guasto previsti

- La lettura che non riceve la scadenza, o che non la guarda: A-347.
- L'impronta dell'archivio che si calcola tutta d'un colpo, senza scadenza: A-347.
- Un blocco fermato a metà che lascia l'importazione in uno stato diverso da quello di prima:
  A-347.

### 7. Test aggiunti

A-347.

### 8. Cosa non implementa

- **Il passo 2**, descritto sotto. Con il solo passo 1 un backup da 2,6 GB si importa ancora
  solo alzando il limite, e ogni blocco rilegge tutto l'archivio.
- **L'atto del blocco dopo una lettura lunga.** In un blocco dell'importazione vera la lettura
  può arrivare ai tre quarti del tempo concesso, e a quel punto la scadenza del blocco (al più
  metà del tempo) è già passata. Il blocco porta comunque un atto, con i suoi documenti, per
  non restare fermo: se quell'atto non sta nel quarto che resta, la pagina si interrompe ancora
  senza messaggio. Saltare l'atto non servirebbe, perché ogni blocco rifarebbe la stessa
  lettura e non andrebbe mai avanti. Lo risolve il passo 2, che toglie la lettura lunga dai
  blocchi.
- **I limiti del server diversi da quello di PHP.** Davanti a PHP può esserci un altro limite,
  per esempio quello del server web o del suo intermediario (FastCGI, proxy). L'albo non lo
  conosce: se è più basso di quello di PHP, la pagina si interrompe ancora senza messaggio.
- **Il tempo misurato da PHP.** Su Linux PHP conta il tempo di calcolo, non quello
  dell'orologio. La lettura guarda l'orologio, che corre almeno altrettanto: al più si ferma
  un po' prima del necessario, mai dopo.

### 9. Come si prova su un'installazione reale

Sulla copia di prova, con il backup vero e il limite di PHP rimesso al valore di partenza:
leggere il backup dalla schermata dell'importazione. Al posto della pagina interrotta deve
comparire il messaggio con il numero di voci lette. Poi alzare il limite e rileggere.

## Il passo 2, come era stato proposto

**Le impronte si calcolano una volta, a blocchi, e si ricordano.** Il conto pesante dipende
solo dal contenuto dell'archivio, e oggi si rifà fino a quattro volte nella sola richiesta
che avvia l'importazione, poi due volte a ogni blocco. Il passo 2 lo fa una volta:

1. Scelto il backup, una schermata di preparazione calcola le impronte a blocchi, una
   richiesta dopo l'altra, come fa già l'importazione vera con gli atti. Ogni blocco si ferma
   prima della scadenza e riprende da dove era arrivato. La pagina mostra quante voci mancano.
2. Le impronte, quella dell'archivio intero compresa, si salvano in un'impostazione legata a
   quel file. La legano il nome, la dimensione, la data di modifica del file e l'elenco delle
   voci dell'archivio con i loro controlli interni, che si legge in un attimo senza
   decomprimere niente.
3. Il rapporto a secco, l'avvio e i blocchi usano le impronte salvate se il legame regge. Se
   il file è cambiato, si rifà la preparazione.

**La decisione che serve.** Oggi a ogni blocco si ricalcola l'impronta dell'archivio intero,
e così si vede se il file è cambiato a metà dell'importazione. Con il passo 2 il controllo
diventa il legame del punto 2: dimensione, data di modifica e controlli interni dello zip.
Questo legame non vede un file riscritto con la stessa dimensione, la stessa data e gli
stessi controlli interni. Può farlo solo chi ha accesso in scrittura alla cartella dei
backup, cioè chi amministra il server. In alternativa si tiene il ricalcolo completo
dell'impronta, ma a blocchi anch'esso, e l'importazione resta lenta: 2,6 GB letti a ogni
blocco. La scelta è di chi decide sul prodotto.

**Decisione del 9 novembre 2026**: il calcolo una volta, poi il controllo veloce del legame.

## Com'è andata (passo 1)

Come da piano. A-347 passa; la suite dell'importazione è verde, tranne A-193, che fallisce
soltanto in questo ambiente e anche su `main`.

Nel blocco dell'importazione vera ci sono due controlli in fila: l'impronta dell'archivio e
poi la lettura. Ognuno ferma il blocco anche se l'altro manca, quindi togliere la scadenza a
uno solo non basta perché la prova se ne accorga. Lo si dichiara, come in altre schede.
Toglierla a tutti e due la prova lo vede. L'impronta dell'archivio, invece, si prova anche da
sola.

Il controllo dell'orologio dentro la lettura di un file, pezzo per pezzo, serve per un file
solo molto grande. Con l'archivio della prova lo anticipa il controllo che si fa prima di ogni
voce. Il modulo dell'importazione mostra il messaggio se il tempo finisce mentre calcola
l'impronta dell'archivio. Nella stessa richiesta però il rapporto legge prima e si ferma prima,
quindi da una prova quella strada non si raggiunge. Tutte e due le cose si dichiarano.

| Guasto introdotto | Visto da |
|---|---|
| La schermata che non dà nessuna scadenza | A-347 |
| La lettura che ignora la scadenza ricevuta | A-347 |
| Nessun controllo prima di ogni voce dell'archivio | A-347 |
| L'impronta dell'archivio senza scadenza | A-347 |
| Il blocco che legge senza scadenza | nessuna, perché lo ferma l'impronta |
| Il blocco che calcola l'impronta senza scadenza | nessuna, perché lo ferma la lettura |
| Il blocco senza scadenza né per l'impronta né per la lettura | A-347 |
| Il file SQL da solo con il testo dell'archivio | A-347 |
| L'archivio non riconosciuto come tale nel testo del file SQL | nessuna, perché con l'archivio della prova la lettura si ferma prima, sulla prima voce |

## Il passo 2, com'è andato

**Cosa fa.** Un backup scelto dalla cartella, prima del rapporto, si prepara. La preparazione
scorre le voci dell'archivio e calcola l'impronta di ogni file, poi legge l'archivio intero per
la sua impronta, e si ferma a metà del tempo che il server concede alla richiesta. Se finisce,
nella stessa richiesta resta il tempo per il rapporto. Se non finisce, al posto del rapporto la
schermata dice a che punto è e offre **Continua la preparazione**. Il rapporto, l'avvio e i
blocchi usano le impronte salvate finché il legame regge, e leggono solo il file SQL. Senza
preparazione pronta, per esempio con un backup caricato dal computer, la lettura è quella di
sempre, con il passo 1.

**Le scelte nel codice.**

- `PreparazioneBackup` (`includes/class-preparazione-backup.php`) tiene lo stato in
  `albo_pretorio_preparazione_backup` e le impronte dei file in pezzi da 200,
  `albo_pretorio_preparazione_backup_pezzo_N`. Un'opzione sola con migliaia di file potrebbe
  superare il limite di una richiesta alla banca dati (`max_allowed_packet`) dei server più
  vecchi, che su MariaDB 5.5 vale un megabyte se nessuno l'ha alzato.
- Ogni pezzo si scrive prima dello stato che lo conta. Se la richiesta si ferma in mezzo, il
  blocco dopo riscrive lo stesso pezzo. Un pezzo che manca, o uno stato rovinato, fanno
  ricominciare da capo.
- Il conto a metà dell'impronta dell'archivio si salva come testo: il contesto del calcolo
  SHA-256 di PHP, serializzato e codificato in base64, e riletto ammettendo solo quella
  classe. L'impronta dell'archivio resta quindi l'impronta vera del file, la stessa di prima,
  e il registro dell'importazione continua a riportarla.
- Il legame (`LettoreBackup::legame()`) è l'impronta di dimensione, data di modifica e indice
  dell'archivio, con nome, dimensioni, controllo interno (CRC), data e metodo di ogni voce.
  Si legge senza decomprimere niente.
- Una preparazione alla volta, sotto un lucchetto della banca dati. Mentre si importa un
  backup, la lettura di un altro si rifiuta: buttarne la preparazione rallenterebbe i
  blocchi che restano.
- Lo scorrere delle voci è uno solo (`LettoreBackup::scorri_voci()`), per la lettura intera e
  per la preparazione: errori e nomi doppi si trattano allo stesso modo. Ogni impronta porta la
  posizione della sua voce, così un nome doppio si riconosce anche quando la prima voce era
  stata letta in un'altra richiesta.

**Dalla rilettura prima di Codex.**

- Un conto a metà rovinato nella banca dati faceva lanciare un'eccezione a PHP, e la pagina
  si fermava con un errore a ogni richiesta. Ora un conto che non si legge vale come nessuno:
  la preparazione ricomincia da capo (A-368).
- La preparazione restava nella banca dati per sempre, con i nomi dei file dell'archivio, che
  in un backup vecchio possono contenere nomi di persone. Ora si toglie quando l'importazione
  di quel backup finisce o si interrompe (A-367). Una preparazione di un backup che poi non si
  importa resta finché non se ne prepara un altro: è un solo backup alla volta.

**Dalla revisione automatica.**

- Un solo file dell'archivio che non si legge in metà del tempo concesso a una richiesta
  faceva ripartire ogni "Continua la preparazione" dalla stessa voce, senza fine e senza dire
  perché. Ora la prima voce di ogni blocco si prova sempre, anche a tempo già finito, e
  l'impronta dell'archivio intero legge sempre almeno un pezzo: un blocco o avanza, o si ferma
  con un errore che nomina il file e dice di alzare il tempo massimo di PHP
  (`max_execution_time`). Quanto preparato resta (A-369).

**Che cosa resta coperto anche con il controllo veloce.** Un file dell'archivio, quando si
importa, si copia e si ricontrolla con la sua impronta: un documento cambiato di nascosto non
entra comunque. Il file SQL si rilegge a ogni blocco. Quello che il legame non vede è un file
SQL riscritto con la stessa dimensione, la stessa data e lo stesso controllo interno, da chi
scrive nella cartella dei backup del server.

**Limiti dichiarati.**

- La preparazione va avanti solo con il pulsante, una richiesta per clic: niente si avvia da
  solo. Per un archivio di 2,6 GB su un server con 30 secondi a richiesta servono decine di
  clic. Si può alzare il limite di PHP per farne meno.
- Il controllo del file cambiato durante l'ultimo blocco della preparazione (fra l'inizio e la
  fine della stessa richiesta) non ha una prova: servirebbe cambiare il file a metà della
  richiesta. Se il file cambia fra un blocco e l'altro, lo vede A-366.
- La prova del legame cambia la data o un file con una dimensione diversa. Un file riscritto
  con la stessa dimensione e un controllo interno diverso lo vede il codice, ma nessuna prova
  lo costruisce, perché uno zip con le stesse dimensioni compresse non si ottiene a comando.
- Un file dell'archivio più lungo di quanto il server legge in metà del tempo di una richiesta
  non si prepara: serve alzare il tempo massimo di PHP. Si è scelto l'errore chiaro invece di
  ricordare l'impronta a metà di un singolo file, che avrebbe chiesto un conto in più per ogni
  voce.

| Guasto introdotto | Visto da |
|---|---|
| L'impronta del backup ricalcolata anche con la preparazione pronta | A-365 |
| Il rapporto che non usa le impronte preparate | A-365 |
| Il blocco che non usa le impronte preparate | A-365 |
| Le impronte salvate usate senza guardare il legame | A-366 |
| La preparazione senza lucchetto | A-367 |
| La preparazione del backup in importazione buttata per leggerne un altro | A-367 |
| Un pezzo mancante che non fa ricominciare | A-368 |
| Il numero delle impronte salvate non controllato | A-368 |
| La preparazione sbagliata che resta dopo un errore | A-368 |
| Il rapporto mostrato prima della fine della preparazione | A-347, A-368 |
| I file SQL letti nei blocchi prima non ricordati | A-368 |
| I file letti nei blocchi prima non ricordati | A-368 |
| L'impronta dell'archivio a pezzi senza scadenza | A-364 |
| Il pezzo rimasto da una richiesta interrotta non tolto | A-368 |
| Le impronte salvate di nuovo a ogni blocco | A-364 |
| Il conto a metà rovinato che lancia un'eccezione | A-368 |
| La preparazione che resta a importazione finita | A-367 |
| La preparazione che resta a importazione interrotta | A-367 |
| Il file cambiato durante l'ultimo blocco non visto | nessuna, limite dichiarato sopra |
| La prima voce del blocco non provata a tempo finito | A-369 |
| L'impronta dell'archivio intero senza almeno un pezzo per blocco | A-369 |
| Il blocco fermo sulla stessa voce senza errore | A-369 |
