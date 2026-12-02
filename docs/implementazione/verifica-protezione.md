# Rifai la verifica della protezione

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, in attesa di revisione.** Requisito ALBO-35, riga di collaudo A-379.
Segue `importazione-vera.md`.

## In tre paragrafi

**Cosa costruiamo.** L'importazione non parte se la protezione della cartella dei documenti
non risulta verificata, perché il componente comune non deposita nessun documento in una
cartella che potrebbe essere aperta. Il messaggio di oggi mandava a "la schermata del
meccanismo comune", che non esiste. Al suo posto: un riquadro **"Protezione dei documenti"**
nella schermata dell'importazione, che compare solo quando serve, dice l'ultimo esito della
verifica (con il codice di risposta del server) e i passi veri, e ha il pulsante **"Rifai la
verifica"**.

**Come la costruiamo.** La verifica è del componente comune: chiede al sito stesso un file
esca della cartella protetta e guarda se il server lo nega. Si rifà da sola solo quando si
attiva il componente comune e quando un deposito deve riscrivere le regole della cartella;
il pulsante la chiede a mano con `conformita_core_verifica_protezione_allegati()`, attraverso
lo stesso modulo dell'importazione (stesso gettone di sicurezza, stessi permessi). I passi
dipendono dall'esito. Se la verifica non sa concludere (sito dietro una password, che
risponde 401; il server che non risponde alle richieste del sito verso se stesso;
certificato non riconosciuto), il riquadro spiega il controllo a mano del file esca fisso
`conformita-core-protetto/prova-accesso-diretto.txt` e, solo dopo quel controllo riuscito,
la costante `CONFORMITA_CORE_PROTEZIONE_CONFERMATA` in `wp-config.php`. Se la verifica dice
che la cartella è aperta, la costante non si suggerisce: va sistemato il server. Se la
costante è dichiarata e la verifica dice cartella aperta, il riquadro resta e chiede di
toglierla.

**Come si prova che funziona, e come si prova che il test è vero.** Con un server finto che
risponde 401 l'avvio si ferma con il messaggio nuovo e il riquadro mostra esito, passi e
pulsante; un invio senza gettone valido o senza permesso non rifà niente; con il server che
nega, il pulsante porta l'esito a "verificata", il riquadro sparisce e l'importazione parte.
Con il server che serve l'esca: niente costante fra i passi; con la costante dichiarata
l'avviso resta. Togliendo l'operazione "verifica" o l'avviso per la cartella aperta con la
costante, le prove diventano rosse.

## Norme e fonti

- Nessuna norma nuova. La protezione della cartella serve gli atti scaduti invisibili e il
  principio di riservatezza del Regolamento (UE) 2016/679, art. 5, par. 1, lett. f),
  **citato a memoria**, già applicato dal componente comune.
- Il funzionamento della verifica (esca con nome nuovo a ogni verifica, esca fissa
  `prova-accesso-diretto.txt`, dinieghi 403 e 404, 401 e reindirizzamenti come esito
  `ignota`, costante di conferma che fa depositare comunque) è **letto** dal codice del
  componente comune, interfaccia 1.18.0.

## I nove punti, in breve

1. **File**: `includes/class-importazione.php` (messaggio, `verifica_protezione()`),
   `includes/class-schermata-importazione.php` (riquadro, operazione `verifica`),
   `tests/ImportazioneVeraTest.php`.
2. **Requisito**: ALBO-35.
3. **Percorso**: chi importa apre la schermata; se la protezione non è verificata vede il
   riquadro, preme "Rifai la verifica" e, se l'esito diventa "verificata", importa.
4. **Dati**: nessuno nuovo; la verifica aggiorna l'esito conservato dal componente comune.
5. **Permessi**: quelli dell'importazione, con il gettone dei suoi moduli.
6. **Guasti previsti**: il messaggio che manda a una schermata che non esiste (A-379); la
   costante suggerita per una cartella aperta (A-379); la costante che nasconde una cartella
   aperta (A-379); la verifica rifatta da chi non ha il permesso o senza gettone (A-379).
7. **Prove**: A-379.
8. **Cosa non implementa**: non cambia la verifica del componente comune e non scrive
   `wp-config.php`: la costante resta una scelta di chi gestisce il server. L'indirizzo
   dell'esca non si stampa, come vuole il componente comune: si descrive a parole.
9. **Su un'installazione reale**: sulla copia di prova, dietro la password della cartella,
   la verifica risponde 401; si controlla a mano l'esca da un browser, poi si decide la
   costante.

## Com'è andata

Come da piano. Il componente comune non ha una schermata della protezione: il pulsante sta
nell'albo, che è dove serve. Una prova che il componente comune avesse bisogno di un suo
pulsante non è emersa.

| Guasto introdotto | Visto da |
|---|---|
| L'operazione "verifica" tolta | A-379 |
| L'avviso nascosto anche con cartella aperta e costante dichiarata | A-379 |
