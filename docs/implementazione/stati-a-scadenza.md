# Stati a scadenza: tolto dall'albo e annullato

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, righe A-236 (rafforzata) e A-370 verdi in locale.** ALBO-05, e chiude il
limite dichiarato in A-236. Chiede il componente comune dall'interfaccia `1.18.0`.

## In tre paragrafi

**Cosa costruiamo.** Un atto tolto dall'albo prima del tempo, o annullato, sparisce dalla
vista pubblica per la data di fine, come ogni altro atto. Ma il componente comune, fino alla
`1.17.0`, trattava come scaduto soltanto un atto pubblicato o concluso. Così, se un altro
componente apriva il tipo atto ai programmi esterni, per un atto tolto o annullato WordPress
rispondeva al visitatore "non hai il permesso" invece di "non trovato", cioè diceva che
l'atto esiste; e all'amministratore consegnava da quella strada documenti e commenti
dell'atto. Con il tipo chiuso, com'è nell'albo, il caso non si presentava. Ora l'albo dichiara
i due stati al componente comune come stati a scadenza, e il componente comune, passata la
fine, li tratta come un pubblicato scaduto su ogni strada.

**Come lo costruiamo.** Una dichiarazione in più all'avvio, accanto a quella dello stato
concluso: `conformita_core_dichiara_stati_a_scadenza()` con i due stati. A differenza del
concluso, uno stato a scadenza non apre i documenti a chi ha il solo permesso di consultare
gli scaduti: è proprio quello che la rimozione anticipata deve evitare. Prima della fine
resta tutto come prima: l'annullato in corso si vede sull'albo con il suo segno fino alla
sua fine.

**Come si prova che funziona, e come si prova che il test è vero.** A-236 ora guarda anche
l'amministratore e anche le tracce con lo stato "tolto dall'albo", sul tipo aperto da un altro
componente. A-370 fa lo stesso con un annullato scaduto, e come controllo positivo mostra che
il giorno dell'annullamento l'atto è ancora sull'albo: a toglierlo è la data. Togliere uno dei
due stati dalla dichiarazione fa cadere la sua riga.

## I nove punti

### 1. File che si pensa di creare o modificare

- `includes/class-tipo-atto.php`: la dichiarazione.
- `albo-pretorio-pa.php`, `bin/installa-core.sh`, `.wp-env.json`, `README.md`: interfaccia
  `1.18.0`, componente comune fissato a `01dc008`.
- `tests/ScadutiInvisibiliTest.php`: A-236 rafforzata, A-370 nuova, la sentinella A-178.
- `docs/`: catalogo, requisiti, sicurezza, schede della defissione e della pubblicazione
  conclusa.

### 2. Requisito servito

ALBO-05: l'atto defisso esce dalla vista pubblica, per chiunque. L'annullato scaduto segue la
stessa regola (ALBO-18, la scadenza per la data letta).

### 3. Il percorso di chi usa il sito

Nessun gesto nuovo e nessuna schermata nuova.

### 4. Dati letti e scritti

Nessuno. La dichiarazione vive nella memoria della richiesta, come quella dei conclusi.

### 5. Permessi

Nessun permesso nuovo. Chi consulta gli scaduti continua a non aprire i documenti di un atto
tolto o annullato.

### 6. Modi di guasto previsti

- Uno dei due stati dimenticato nella dichiarazione.
- Uno stato a scadenza che apre i documenti a chi consulta.
- L'annullato in corso nascosto prima della sua fine.
- Una seconda dichiarazione nella stessa richiesta trattata come errore.

### 7. Test aggiunti

In `docs/collaudo.md`, sezione della defissione anticipata: A-236 rafforzata e A-370.

### 8. Cosa non implementa

Niente sui documenti per chi consulta: restano chiusi per il tolto e l'annullato, come prima.

### 9. Come si prova su un'installazione reale

Su una copia di prova con un altro componente che apre il tipo atto: chiedere all'interfaccia
per programmi un atto tolto dall'albo deve dare "non trovato", da anonimo e da
amministratore.

## Com'è andata davvero

- La sentinella A-178 ha visto il codice d'errore del componente comune per la seconda
  dichiarazione, che contiene la parola "scadenza": è aggiunto al suo elenco, come quello dei
  conclusi.
- Il controllo positivo di A-370 non può usare le strade di WordPress: un annullato in corso
  è uno stato non pubblico e WordPress non lo mostra comunque. Usa la pagina dell'albo e il
  suo elenco, che passa dal filtro comune.

## Rotture volute

| Guasto introdotto | Visto da |
|---|---|
| Il tolto dall'albo non dichiarato | A-236 |
| L'annullato non dichiarato | A-370 |
| Nessuna dichiarazione | A-236, A-370 |
