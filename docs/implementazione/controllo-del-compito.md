# Controllo del compito orario

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, righe A-358..A-363 verdi in locale.** ALBO-19.

## In tre paragrafi

**Cosa costruiamo.** Ogni ora il compito alla scadenza porta gli atti finiti a
"Pubblicazione conclusa", e il componente comune lascia un segno, il battito, a ogni giro
arrivato in fondo. Se il cron di sistema si ferma, gli atti scaduti restano comunque
nascosti al pubblico, perché a nasconderli è la data letta; ma lo stato non si aggiorna più,
e nessuno se ne accorge. Questa unità guarda il battito: quando è più vecchio di una soglia
che l'amministrazione sceglie, manda un messaggio di posta alle persone che ha indicato e
mette un avviso nella bacheca di chi pubblica. La soglia e i destinatari si scelgono in una
schermata nuova, **Controllo del compito orario**, nel menu dell'albo. Nessun valore è già
scritto: finché non si salva, la bacheca chiede di farlo, e il resto dell'albo funziona come
prima.

**Come lo costruiamo.** Il controllo gira all'inizio di ogni richiesta al sito, comprese
quelle con cui il cron di sistema chiama WordPress, e costa una lettura di due impostazioni.
Il riferimento è l'istante dell'ultimo battito; senza nessun battito, l'istante in cui si è
salvata l'impostazione. Oltre la soglia parte un messaggio, uno solo per volta grazie a un
lucchetto, e poi uno ogni 24 ore finché il compito resta fermo. Se il compito riparte e poi
si ferma di nuovo, il messaggio parte subito. Se l'invio non riesce, si riprova dopo un'ora,
e la bacheca lo dice.

**Come si prova che funziona, e come si prova che il test è vero.** Le prove scrivono il
battito con l'istante voluto e fissano l'orologio, poi fanno una richiesta. Il messaggio si
intercetta prima che esca, e si guarda a chi va e che cosa dice. Ogni avviso ha accanto il
suo controllo: sotto la soglia nessun messaggio, la seconda richiesta non ne manda un
secondo, un abbonato non vede l'avviso in bacheca. I guasti introdotti a mano sono nella
tabella in fondo.

## I nove punti

### 1. File che si pensa di creare o modificare

- `includes/class-controllo-compito.php`: impostazione, stato, invio, avviso in bacheca.
- `includes/class-schermata-controllo-compito.php`: la schermata e il salvataggio.
- `albo-pretorio-pa.php`: gli agganci.
- `tests/ControlloCompitoTest.php`: le prove.
- `docs/`: collaudo, requisiti, dati, architettura.

### 2. Requisito servito

ALBO-19: il battito di controllo con l'avviso. È una scelta di prodotto: nessuna norma chiede
un avviso, ma il guasto silenzioso di un compito pianificato è quello che i provvedimenti del
Garante del marzo 2026 hanno sanzionato (citati in `requisiti.md`).

### 3. Il percorso di chi usa il sito

Chi pubblica apre **Controllo del compito orario**, legge che cosa fa il controllo, sceglie la
soglia in ore (da 2 a 72) e scrive uno o più indirizzi di posta, uno per riga, al massimo
cinque. Salva. La schermata mostra l'ultimo battito e se il compito risulta fermo. Quando il
compito si ferma oltre la soglia, arriva un messaggio e la bacheca lo dice a chi pubblica.

### 4. Dati letti e scritti

- `albo_pretorio_controllo_compito`: soglia, destinatari, chi ha salvato e quando.
- `albo_pretorio_controllo_compito_invio`: l'ultimo tentativo di invio, se è riuscito, e il
  riferimento a cui si riferiva.
- Il battito, che è del componente comune, si legge e non si scrive.

### 5. Permessi

La schermata e il salvataggio chiedono il permesso di pubblicare atti, con il gettone. L'avviso
in bacheca va a chi ha quel permesso. Il controllo all'inizio della richiesta non chiede
permessi perché non legge niente dalla richiesta e non mostra niente: manda solo il messaggio
agli indirizzi salvati.

### 6. Modi di guasto previsti

- Soglia o indirizzi non validi salvati.
- Il messaggio che parte sotto la soglia, o che non parte oltre.
- Un messaggio a ogni richiesta, o due richieste insieme che ne mandano due.
- Un invio fallito che non si riprova, o che si riprova a ogni richiesta.
- Nessun battito, mai: il controllo non deve tacere per sempre.
- L'impostazione rovinata nella banca dati: si tratta come non salvata.

### 7. Test aggiunti

In `docs/collaudo.md`, sezione "Controllo del compito orario": A-358..A-363.

### 8. Cosa non implementa

- **Un server spento.** Se il sito non riceve nessuna richiesta, né dal cron di sistema né da
  un visitatore, nessun codice di WordPress gira, e nessun avviso può partire da qui. Lo vede
  solo un controllo esterno, che è fuori dal componente.
- **Gli atti falliti dentro un giro.** Il battito li conta; l'avviso guarda solo se il compito
  gira.

### 9. Come si prova su un'installazione reale

Sulla copia di prova: salvare una soglia di 2 ore e il proprio indirizzo, fermare il cron di
sistema, aprire una pagina del sito dopo tre ore. Arriva il messaggio e la bacheca lo dice. Si
riaccende il cron: dopo il giro successivo l'avviso sparisce.

## Com'è andata davvero

- Il controllo è agganciato a `init` con priorità 99 e si ferma se l'avvio dell'albo non è
  arrivato in fondo: senza, il meccanismo comune può mancare.
- Il messaggio non ha dati degli atti: dice solo da quando il compito non gira, la soglia e che
  cosa fare.
- Gli indirizzi si controllano uno per uno e un indirizzo non valido rifiuta tutto il
  salvataggio, invece di sparire in silenzio.
- Dalla rilettura prima di Codex: sotto il lucchetto l'ultimo invio si legge direttamente dalla
  banca dati. La cache delle opzioni ricordava l'opzione come assente al primo fermo, e due
  richieste vicine potevano mandare due messaggi. Se la rilettura non riesce non si manda.
- Il controllo legge prima l'impostazione, che è fra le opzioni caricate a ogni richiesta, e
  senza impostazione non legge il battito: niente query in più sulle pagine pubbliche.

## Rotture volute

| Guasto introdotto | Visto da |
|---|---|
| Fermo anche alla soglia esatta | A-359, A-361 |
| Senza battito il controllo tace | A-361 |
| Il fermo nuovo aspetta 24 ore dall'ultimo messaggio | A-360 |
| L'invio fallito aspetta 24 ore | A-360 |
| Un messaggio a ogni richiesta | A-360 |
| Senza lucchetto | A-363 |
| Rilettura sotto il lucchetto dalla cache | A-363 |
| Rilettura non riuscita trattata come nessun invio | A-363 |
| Battito letto anche senza impostazione | A-361 |
| Invio fallito registrato come riuscito | A-360 |
| Soglia rovinata nella banca dati accettata | A-358 |
| Indirizzi non controllati | A-358 |
| Avviso in bacheca a chiunque | A-362 |
| Controllo non agganciato alle richieste | A-359 |
| Salvataggio senza permesso | A-358 |
| Salvataggio senza gettone | A-358 |
