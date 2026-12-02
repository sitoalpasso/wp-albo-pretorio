# Importazione dallo stesso sito, senza backup

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, in attesa di revisione.** Requisito ALBO-35, righe di collaudo
A-372..A-376. Segue l'importazione a secco (`importazione-a-secco.md`), l'importazione vera
(`importazione-vera.md`) e i backup grandi (`backup-grandi.md`), di cui riusa rapporto,
avvio, blocchi e preparazione.

## In tre paragrafi

**Cosa costruiamo.** Quando il plugin "Albo Pretorio On line" è installato sullo stesso sito,
i suoi dati sono già qui: le tabelle nella stessa banca dati, con il prefisso del sito, e i
documenti nella cartella `AllegatiAttiAlboPretorio` dei caricamenti. Oggi per importarli
bisogna fare il backup dal suo menu, lasciarlo nella sua cartella dei backup e leggerlo: un
archivio di gigabyte che si crea, si conserva e si rilegge a ogni passo. Con questa unità
nella schermata dell'importazione compare una voce in più, "Albo Pretorio On line di questo
sito": si scelgono direttamente le sue tabelle e la sua cartella, senza backup. Il resto non
cambia: prima il rapporto a secco, poi la conferma esplicita, poi l'importazione a blocchi,
che si può rilanciare senza doppioni.

**Come la costruiamo.** Una classe nuova, `SorgenteSito`, legge le tabelle e le impostazioni
del plugin di provenienza e restituisce la stessa cosa che il lettore del backup ricava da un
archivio, nella stessa forma: il rapporto, l'avvio e i blocchi non vedono differenze. I file
si elencano dalla cartella, mai dai percorsi scritti nella banca dati: il percorso registrato
serve solo a trovare il file nell'elenco, come per un archivio. Le impronte dei file si
calcolano una volta, a blocchi, con la preparazione dei backup grandi, e valgono finché la
cartella resta quella (nome, dimensione e data di modifica di ogni file). Ogni file si copia
in un file temporaneo e si ricontrolla con la sua impronta prima del deposito. L'impronta
che riconosce la sorgente fra un passo e l'altro unisce la cartella, il contenuto delle
tabelle lette e le due impostazioni della numerazione, le sole che il rapporto usa: se cambia
una riga, un file o il contatore, per esempio perché si pubblica sul vecchio albo mentre si
importa, l'avvio o il blocco si fermano come per un backup cambiato. Le altre impostazioni del
vecchio albo restano fuori dall'impronta, perché alcune cambiano senza che si pubblichi nulla.

**Come si prova che funziona, e come si prova che il test è vero.** La prova più forte è il
confronto: lo stesso albo di prova, letto dalle tabelle del sito e dal suo backup, deve dare
lo stesso rapporto, parte per parte (A-372). Poi l'importazione intera dalla schermata, con i
file arrivati byte per byte e la sorgente identica prima e dopo (A-373); la sorgente cambiata
fra il rapporto e la conferma, e a metà importazione, mentre le impostazioni che non contano
non fermano nulla (A-374); i nomi che porterebbero fuori
dalla cartella (A-375); la scelta che compare solo con le tabelle presenti e la preparazione a
blocchi (A-376). I guasti introdotti a mano sono nella tabella in fondo.

## Norme e fonti

Nessuna norma nuova. È un altro modo di leggere la stessa sorgente: le regole che il rapporto
applica sono quelle di ALBO-35, che rinvia ad ALBO-05, ALBO-08, ALBO-11 e ALBO-33, con le
loro fonti in `docs/requisiti.md`. Due punti toccano un principio già applicato, il primo citato **a memoria** e non riletto
per questa unità:

- i documenti arrivano byte per byte e si ricontrollano con l'impronta: è il principio di
  integrità del Regolamento (UE) 2016/679, art. 5, par. 1, lett. f), già applicato
  dall'importazione vera;
- gli atti scaduti importati restano invisibili al pubblico, come tutti gli scaduti
  (`scaduti-invisibili.md`): questa unità non cambia niente su questo punto.

Le informazioni sul plugin di provenienza (nome delle tabelle, cartella dei documenti,
sottocartelle per anno e mese, file di protezione `.htaccess` e `index.php` nella cartella)
vengono dalla lettura del suo codice, versione 4.13.0, fatta per la mappa di compatibilità.
Dalla stessa lettura, ripresa per questa unità:

- **la cartella è fissa**: all'attivazione e a ogni aggiornamento il plugin di provenienza
  riporta l'impostazione `opt_AP_FolderUpload` a `AllegatiAttiAlboPretorio` (file principale
  del plugin, gestione dell'attivazione). Per questo la cartella si cerca solo lì;
- **quali impostazioni cambiano senza pubblicare**: le sue tabelle si scrivono solo dalle
  azioni degli addetti (pubblicare, modificare, annullare, cancellare); fra le impostazioni,
  la versione (`opt_AP_Versione`) si riscrive a ogni aggiornamento, e l'avviso sullo storico
  (`opt_AP_AvvisoStorico`) quando un addetto lo chiude. Nessuna scrittura arriva dalle visite
  o dai compiti pianificati. Il rapporto usa solo il contatore e l'anno della numerazione
  (`opt_AP_NumeroProgressivo`, `opt_AP_AnnoProgressivo`): sono le sole impostazioni che
  entrano nell'impronta.

## I nove punti

### 1. File che si pensa di creare o modificare

- `includes/class-sorgente-sito.php`: nuova. Presenza delle tabelle, lettura di tabelle e
  impostazioni, elenco e legame della cartella, blocco della preparazione, copia di un file.
- `includes/class-preparazione-backup.php`: la preparazione accetta anche questo sito; per
  una cartella non c'è il file intero da riconoscere, e a scorsa finita si ricontrolla il
  legame.
- `includes/class-importazione.php`: la lettura della sorgente in un punto solo
  (`leggi_sorgente()`), l'impronta, la copia dei file e il messaggio della sorgente cambiata.
- `includes/class-schermata-importazione.php`: la voce nel modulo, la spiegazione, i testi
  della preparazione.
- `albo-pretorio-pa.php`: carica la classe nuova.
- `tests/ImportazioneDalSitoTest.php`: A-372..A-376.

### 2. Requisito servito

ALBO-35, il passaggio da un albo precedente. Nessun requisito nuovo.

### 3. Il percorso di chi usa il sito

Chi ha i due permessi dell'importazione (pubblicare e consultare gli scaduti) apre
"Importazione da Albo Pretorio On line". Se le tabelle del vecchio albo ci sono, sopra il
modulo un paragrafo dice che si possono leggere direttamente, e nell'elenco c'è la voce
"Albo Pretorio On line di questo sito (tabelle e cartella dei documenti)". La sceglie e preme
"Leggi il backup". La prima volta si calcolano le impronte dei documenti: se la cartella è
grande, la pagina dice a che punto è e offre "Continua la preparazione". Poi il rapporto, e
sotto il modulo "Importa" con le conferme di sempre. L'importazione va a blocchi come oggi.
Mentre si importa non si pubblica sul vecchio albo: se succede, il blocco si ferma, si
interrompe, si rilegge e si conferma di nuovo, e gli atti già portati non si riportano.

### 4. Dati letti e scritti

- **Letti**: le tabelle `<prefisso>albopretorio_*` dell'elenco del lettore del backup (atti,
  allegati, categorie, enti, responsabili, dati aggiuntivi degli atti, unità organizzative),
  le impostazioni `opt_AP_*`, i file della cartella `AllegatiAttiAlboPretorio` dei
  caricamenti.
- **Scritti**: niente di nuovo. La preparazione usa le stesse impostazioni dei backup grandi,
  e l'importazione scrive gli atti come oggi. Nelle tabelle e nella cartella del vecchio
  albo non si scrive niente (A-373).

### 5. Permessi coinvolti

Nessuno nuovo: la schermata, i gettoni di sicurezza e i due permessi sono quelli
dell'importazione.

### 6. Modi di guasto previsti

- Il percorso registrato nella banca dati usato per aprire un file: un valore scritto ad arte
  porterebbe fuori dalla cartella. Si apre solo un file dell'elenco della cartella (A-372,
  A-375).
- Un collegamento simbolico nella cartella che punta fuori: non entra nell'elenco, e la copia
  lo rifiuta (A-375).
- Un nome con una risalita (`..`) o assoluto passato alla copia: rifiutato (A-375).
- I file di protezione del vecchio albo contati come documenti: esclusi (A-372, A-375).
- Una riga o un file cambiati fra il rapporto e la conferma, o fra due blocchi: l'avvio non
  parte, il blocco si ferma senza scrivere (A-374). Lo stesso se cambia il contatore della
  numerazione (A-374).
- Un addetto che chiude un avviso del vecchio albo, o un suo aggiornamento, durante
  l'importazione: se l'impronta contasse tutte le impostazioni, l'importazione si fermerebbe
  per niente. Entrano nell'impronta solo quelle che il rapporto usa (A-374).
- Le impronte preparate usate dopo un cambiamento della cartella: non valgono più e la
  lettura prepara di nuovo (A-376).
- Un file copiato diverso da quello preparato: la copia si rifiuta (A-375).
- Una tabella facoltativa che c'è ma non si legge (permessi, tabella rovinata, connessione
  caduta) presa per assente: il rapporto e l'importazione andrebbero avanti senza uffici o
  responsabili, e quei dati si perderebbero in silenzio. L'assenza si riconosce solo dal codice
  d'errore "tabella inesistente" della banca dati (1146); ogni altro errore ferma la lettura
  (A-375).
- Una tabella assente su un sito senza il vecchio albo che scrive errori nel registro del
  server a ogni apertura della schermata: la domanda si fa a errori spenti.

### 7. Test aggiunti

A-372..A-376.

### 8. Cosa non implementa

- **Non disattiva e non tocca il vecchio albo.** Resta com'è: lo si spegne a mano quando
  l'importazione è finita e controllata.
- **Non tollera le pubblicazioni sul vecchio albo durante l'importazione**: le vede e si
  ferma. Ripartire non crea doppioni, ma le impronte della cartella si ricalcolano tutte.
- **Non legge un altro sito**: solo le tabelle con il prefisso di questo sito. Per un altro
  sito resta il backup.
- **I limiti di memoria.** Le tabelle si leggono intere, una alla volta, come le righe di un
  backup. Con un albo molto grande e un limite di memoria basso di PHP la lettura può non
  starci; per gli albi visti finora, qualche migliaio di atti, ci sta.

### 9. Come si prova su un'installazione reale

Sulla copia di prova, con il vecchio albo attivo: scegliere la voce del sito, preparare,
leggere il rapporto e confrontarlo con quello del backup dello stesso giorno (stessi numeri
per esito, stessi file orfani). Poi importare e controllare a campione che i PDF si aprano e
che il vecchio albo funzioni come prima.

## Com'è andata

Come da piano. Il lettore del backup e quello del sito restituiscono la stessa forma, e il
rapporto è identico parte per parte (A-372). Il confronto delle tabelle e della cartella
prima e dopo l'importazione è A-373.

Le tabelle di prova sono temporanee, perché la suite di WordPress trasforma così ogni tabella
creata nelle prove; una tabella temporanea non compare fra quelle elencate dalla banca dati.
Per questo la presenza si chiede leggendo le colonne della tabella, che risponde anche per le
temporanee, e non con l'elenco delle tabelle.

Una prova esistente era già rossa su `main` prima di questa unità: A-188 ("nessuna
scrittura" nella lettura a secco) vede le impostazioni della preparazione dei backup grandi,
scritte da quando c'è il passo 2 di `backup-grandi.md`. Non si corregge qui, per tenere la
modifica su un argomento solo.

| Guasto introdotto | Visto da |
|---|---|
| I collegamenti simbolici nell'elenco della cartella | A-372, A-373, A-374, A-375, A-376 |
| La copia senza il controllo che il file stia dentro la cartella | A-375 |
| L'impronta della sorgente senza il contenuto delle tabelle | A-374 |
| Il file `index.php` della cartella contato come documento | A-372, A-375, A-376 |
| La copia senza il controllo dell'impronta | A-375 |
| Il blocco che non confronta l'impronta della sorgente | A-374 |
| L'impronta con tutte le impostazioni `opt_AP_*`, anche quelle che non contano | A-374 |
| Ogni errore sulle colonne preso per tabella assente | A-375 |
| Ogni errore sulle colonne preso per tabella illeggibile, anche l'assenza vera | A-375 |
