# Continua da solo

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, in attesa di revisione.** Requisito ALBO-35, righe di collaudo A-377 e
A-378. Segue `importazione-vera.md` e `backup-grandi.md`.

## In tre paragrafi

**Cosa costruiamo.** L'importazione va a blocchi: ogni richiesta porta gli atti che stanno
nel suo tempo, e poi si preme "Continua". Con un backup grande, su un server con 30 secondi
per richiesta, passano circa 18 atti per blocco: per un archivio di 2300 atti servono più di
cento clic. Accanto a "Continua" compare **"Continua da solo"**: la pagina, finito un blocco,
fa partire da sé il successivo dopo due secondi, finché l'importazione finisce, chi importa
preme "Fermati" o compare un errore. "Interrompi" resta sempre disponibile.

**Come la costruiamo.** Nessuna superficie nuova: il blocco partito da solo è lo stesso invio
del modulo che parte con un clic, con lo stesso gettone di sicurezza, lo stesso permesso e lo
stesso turno. Il modulo di "Continua da solo" porta un campo in più; la pagina che risponde,
se quel campo c'era, l'operazione è riuscita e l'importazione è ancora in corso, aggiunge un
programma di poche righe che invia di nuovo quel modulo dopo la pausa. Ogni errore, anche
"un'altra richiesta sta lavorando", ferma il proseguimento. Lo ferma anche un blocco non
pulito: il blocco dice perché si è fermato (per il tempo o il numero di atti, per un atto con
esito incerto, perché in quel blocco un atto non è riuscito), e si riparte da soli solo nel
primo caso e senza atti rimasti a metà. Un atto incerto ferma il blocco apposta perché chi
importa lo guardi: la pagina lo dice, con il motivo dell'ultimo atto non riuscito. Senza programmi nel browser niente
parte da solo e restano i pulsanti. "Interrompi" premuto mentre un blocco lavora aspetta il
turno fino a 40 secondi, più del tempo di un blocco, invece di rispondere "si riprova fra
poco".

**Come si prova che funziona, e come si prova che il test è vero.** La pagina si stampa dopo
ogni invio con un blocco di un atto solo: il "Continua" semplice non programma niente, "Continua
da solo" programma l'invio con "Fermati", un errore lo toglie, e da soli si arriva alla fine,
dove non resta niente da programmare (A-377). "Interrompi", con il turno tenuto da un'altra
connessione, aspetta, mentre "Continua" risponde subito (A-378). Togliendo l'attesa o il
controllo dell'esito le prove diventano rosse.

## Norme e fonti

Nessuna norma: è il modo di lavorare della schermata. Il numero di 18 atti per blocco viene
dall'importazione sulla copia di prova con il backup di 2,6 GB.

**Banche dati con un lucchetto solo.** Sul giro con MariaDB 5.5 la prova A-377 era rossa:
l'altra connessione non otteneva il turno. Non era un rilascio mancante nel codice: le prove
girano dentro la transazione della suite, dove il blocco dell'anno non si lascia ma si
trattiene fino alla fine della connessione (`Repertorio::sblocca_anno()`), e con un nome solo
per tutti i lucchetti quello trattenuto tiene anche il turno. In esercizio l'importazione non
lavora dentro la transazione di un altro, e avvio, blocco e "Interrompi" lasciano il turno in
un `finally`. Le prove ora chiudono ogni pagina come una richiesta vera, che lascia quello che
la connessione teneva, e controllano che dopo la pagina nessun lucchetto resti preso. Provate
anche in locale con l'imitazione della banca dati vecchia (`ALBO_LUCCHETTO_UNICO=1`).

## Il blocco rilegge l'archivio?

Con la preparazione pronta (`backup-grandi.md`), un blocco non ricalcola le impronte: apre
l'archivio, ne legge l'indice e il solo file SQL, e copia i file degli atti che porta. Il
tempo del blocco va quasi tutto nella copia e nel deposito dei documenti, quindi non rileggere
l'archivio cambierebbe poco; il numero di clic lo toglie "Continua da solo". Con
l'importazione dallo stesso sito (`importazione-dal-sito.md`) l'archivio non c'è proprio.

## I nove punti, in breve

1. **File**: `includes/class-schermata-importazione.php` (pulsanti, regola `da_solo()`,
   programma), `includes/class-importazione.php` (attesa di "Interrompi"),
   `tests/ImportazioneVeraTest.php`.
2. **Requisito**: ALBO-35.
3. **Percorso**: dopo l'avvio, "Continua da solo"; la pagina si ricarica da sé blocco dopo
   blocco; "Fermati" la lascia ferma con i pulsanti; "Interrompi" chiude.
4. **Dati**: nessuno nuovo.
5. **Permessi**: quelli dell'importazione, controllati a ogni blocco come per un clic.
6. **Guasti previsti**: ripartire dopo un atto incerto o non riuscito, o con un atto ancora
   a metà, superando la fermata che chiede di controllarlo (A-377, anche nella prova degli
   esiti incerti di A-215); ripartire dopo un errore (A-377); ripartire a importazione finita o
   dopo "Interrompi" (A-377); "Interrompi" respinto mentre un blocco lavora (A-378).
7. **Prove**: A-377, A-378.
8. **Cosa non fa**: la scheda deve restare aperta nel browser; chiusa la scheda,
   l'importazione resta in corso e si riprende con "Continua". La preparazione dei backup
   grandi ("Continua la preparazione") va ancora a clic.
9. **Su un'installazione reale**: sulla copia di prova, avviare l'importazione, premere
   "Continua da solo" e guardare il contatore salire senza clic; premere "Fermati", poi
   "Continua da solo" di nuovo, poi "Interrompi" mentre un blocco lavora.

## Com'è andata

Come da piano. Il modulo ha un pulsante che si chiama `submit`, che nasconde il metodo con lo
stesso nome del modulo: il programma invia il modulo con il metodo del prototipo dei moduli.

| Guasto introdotto | Visto da |
|---|---|
| "Interrompi" che non aspetta il turno | A-378 |
| Il proseguimento che non guarda l'esito dell'operazione | A-377 |
