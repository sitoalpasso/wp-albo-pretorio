# Pubblicazione conclusa alla scadenza

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, righe A-349..A-357 verdi in locale.** ALBO-03, e le due righe di ALBO-22
che aspettavano il compito pianificato. Chiede il componente comune dall'interfaccia `1.17.0`.

## In tre paragrafi

**Cosa costruiamo.** Un atto scaduto sparisce dal pubblico da solo, per la data letta, anche
se nessuno fa niente. Nella banca dati però resta "pubblicato", e chi lavora sull'albo vede
pubblicati atti finiti da mesi. Il componente comune ha ora un compito che gira ogni ora,
chiamato dal cron di sistema, e passa a ogni componente i suoi contenuti scaduti. L'albo lo usa
per segnare ogni atto finito regolarmente con uno stato suo, **Pubblicazione conclusa**,
diverso da **Tolto dall'albo**, che resta il segno della defissione anticipata. La scelta dello
stato nuovo è dell'utente (scheda del 4 novembre 2026): così lo stato dice da solo che cosa è
successo, senza leggere il registro.

**Come lo costruiamo.** È un passaggio come gli altri: tutto o niente dentro una transazione,
con l'atto fermo per tutta la durata, e con il gettone che il guardiano riconosce. Parte solo
da un atto pubblicato la cui fine è passata nel fuso del sito. Il meccanismo comune scrive da
sé nel registro la voce della rimozione. Lo stato nuovo cambia altre quattro cose, che vanno
costruite insieme perché altrimenti si rompono il giorno dopo il primo giro del compito:
- la **proroga per disservizio** riapre gli atti già usciti dalla vista (A-135), quindi
  riporta a pubblicato anche un atto concluso, insieme alla fine nuova;
- lo **storico pubblico** accetta le copie degli atti conclusi come quelle degli scaduti
  ancora pubblicati;
- la **consultazione riservata** apre i loro documenti a chi ha il solo permesso di
  consultare: l'albo dichiara lo stato al componente comune, che dall'interfaccia `1.16.0` li
  consegna. Nella costruzione si è aggiunta una quinta cosa, nel componente comune: dalla
  `1.17.0` il filtro di scadenza tratta il concluso come uno scaduto, perché senza la vista
  pubblica cambiava (vedi "Com'è andata davvero");
- un atto concluso **si annulla** come un atto scaduto pubblicato, e nient'altro lo cambia.

**Come si prova che funziona, e come si prova che il test è vero.** Le prove eseguono il
compito del componente comune, con il cron interno di WordPress spento, come lo esegue il cron
di sistema. Ogni rifiuto ha accanto il suo controllo positivo. Per la seconda metà di ALBO-22
si fotografa quello che vede il pubblico prima e dopo il compito: deve essere identico. I
guasti introdotti a mano sono nella tabella in fondo.

## I nove punti

### 1. File che si pensa di creare o modificare

- `includes/class-chiusura-pubblicazione.php`: lo stato, fermo; la concessione del passaggio
  alla scadenza, dell'annullamento e della riapertura con la proroga.
- `includes/class-tipo-atto.php`: registra lo stato, lo dichiara concluso al componente comune
  e registra l'azione alla scadenza.
- `includes/class-passaggi.php`: il passaggio alla scadenza, l'annullamento del concluso, la
  riapertura nella proroga.
- `includes/class-proroga.php`: gli atti toccati comprendono i conclusi.
- `includes/class-copie-storico.php`, `class-scaduti-riservati.php`,
  `class-schermata-scaduti.php`, `class-riquadro-passaggi.php`, `class-esportazione.php`,
  `class-documenti-fermi.php`, `class-analisi-importazione.php`: lo stato nuovo negli elenchi
  degli stati.
- `albo-pretorio-pa.php`, `bin/installa-core.sh`, `.wp-env.json`: interfaccia `1.17.0`.
- `tests/PubblicazioneConclusaTest.php`: le prove.
- `docs/`: catalogo, requisiti, dati, architettura.

### 2. Requisito servito

ALBO-03: l'atto scaduto smette di essere pubblico tempestivamente e senza dipendere dal
traffico. La parte che lo garantisce esiste già (il filtro alla lettura, ALBO-18); questa è la
parte che registra il fatto. ALBO-22, righe che aspettavano il compito.

### 3. Il percorso di chi usa il sito

Nessun gesto nuovo. Il giorno dopo la fine, entro un'ora, l'atto compare nell'elenco degli
atti come "Pubblicazione conclusa". La sua schermata dice che la pubblicazione è finita alla
data di fine. Dal riquadro si può ancora annullare. La consultazione riservata lo elenca e ne
apre i documenti, lo storico pubblico ne accetta la copia, la proroga per disservizio lo
riporta in pubblicazione se un giorno di disservizio cade nel suo periodo.

### 4. Dati letti e scritti

- Lo stato dell'atto: `albo_concluso`.
- Il registro: la voce `rimozione` che il meccanismo comune scrive da sé uscendo da
  pubblicato, e la voce `pubblicazione` quando la proroga riapre. Nessuna voce nuova dell'albo.
- Il battito del compito, che è del componente comune.

### 5. Permessi

Il passaggio alla scadenza non chiede permessi: lo fa il sistema, senza utente, ed è chiuso a
un solo caso, cioè un atto pubblicato con la fine passata. Annullare un concluso chiede il
permesso di annullare e defiggere, come per gli altri. La riapertura è parte della proroga e
chiede il suo permesso.

### 6. Modi di guasto previsti

- Atto concluso il giorno stesso della fine, ancora in pubblicazione.
- Atto in verifica, annullato o tolto prima toccato dal compito.
- Scrittura a metà: lo stato cambia e la voce no, o il contrario.
- Il compito dentro un altro passaggio della stessa richiesta.
- La proroga che non vede più gli atti conclusi, e il periodo che resta incompleto.
- Chi consulta che perde i documenti, lo storico che rifiuta la copia.
- Un concluso che si modifica, torna pubblicato fuori dalla proroga o si cancella.

### 7. Test aggiunti

In `docs/collaudo.md`, sezione "Pubblicazione conclusa alla scadenza": A-349..A-357.

### 8. Cosa non implementa

- **L'avviso quando il battito invecchia** (ALBO-19): resta da fare, su un'unità sua.
- **Il referto** (ALBO-07): aspetta il regolamento dell'amministrazione.
- **Gli atti conclusi prima dell'aggiornamento**: non ce ne sono. Al primo giro il compito
  porta a concluso tutti gli scaduti ancora pubblicati, 500 per giro e per sezione: con 2.300
  atti scaduti servono cinque giri, cioè cinque ore.

### 9. Come si prova su un'installazione reale

Sulla copia di prova, con il cron di sistema attivo: il giorno dopo la fine di un atto, entro
un'ora, l'elenco lo mostra come "Pubblicazione conclusa". Un utente con il solo permesso di
consultare gli scaduti ne apre il documento.

## Com'è andata davvero

- **La vista pubblica cambiava.** La prova A-355 fotografa ogni strada prima e dopo il
  compito, sul tipo aperto da un altro componente. Al primo giro non era identica: per uno
  stato non pubblico WordPress lascia nel feed generale dei commenti quelli scritti sui
  documenti dell'atto, e l'interfaccia per programmi risponde "non hai il permesso" invece di
  "non trovato". Succedeva anche con il tipo chiuso, che è il caso normale. Si è corretto nel
  componente comune (righe C-330..C-331, interfaccia `1.17.0`), che tratta lo stato concluso
  dichiarato come un pubblicato scaduto. L'albo ora chiede la `1.17.0`.
- **Lo stesso limite restava per "tolto dall'albo" e "annullato"**, che non sono dichiarati
  conclusi: non si sono dichiarati conclusi perché aprirebbero i documenti a chi ha il solo
  permesso di consultare, che è proprio quello che la defissione anticipata deve evitare. Si
  è chiuso dopo con gli stati a scadenza del componente comune (`1.18.0`, scheda
  `stati-a-scadenza.md`), che non aprono i documenti.
- **La proroga** riapre il concluso leggendo lo stato dalla fotografia dell'atto, dentro la
  stessa transazione, e non da un dato in più nel risultato dell'anteprima: un campo in più
  rompeva A-138.
- **Non provati da una riga apposta**: il passaggio chiesto da dentro un altro passaggio della
  stessa richiesta (lo ferma il controllo comune "occupato", come per gli altri passaggi), e
  il rilancio dell'importazione su un atto già concluso (`AnalisiImportazione::portato()`).

## Rotture volute

| Guasto introdotto | Visto da |
|---|---|
| Guardiano senza la conclusione in corso | A-350, A-351, A-352 |
| Concluso anche il giorno stesso della fine | A-351 |
| Proroga che non seleziona i conclusi | A-353 |
| Riapertura senza riscrivere lo stato | A-353 |
| Storico che rifiuta la copia del concluso | A-357 |
| Esportazione senza lo stato concluso | A-357 |
| Schermata degli scaduti che non elenca il concluso | A-354 |
| Schermata che non apre i documenti del concluso a chi consulta | A-354 |
| Stato registrato come pubblico | A-349..A-352 |
| Nessuna dichiarazione al componente comune | A-349, A-354 |
| Annullamento che non accetta il concluso | A-352 |
| Riquadro non agganciato al concluso | A-352 |
| Riquadro senza l'annullamento | A-352 |
| Chiave del file che si toglie a tutti con un atto concluso | A-352 |
| Componente comune `1.16.0`, senza il filtro sui conclusi | A-355 |
