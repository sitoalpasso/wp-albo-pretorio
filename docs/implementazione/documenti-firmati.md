# Documenti firmati .p7m

Scheda di lavorazione. Scritta prima del codice come piano; aggiornata a lavoro finito con
com'è andata davvero.

**Stato: costruita, in attesa di revisione.** Requisiti ALBO-35 (importazione) e il deposito
dei documenti dell'atto. Righe di collaudo A-381 e A-382.

## In tre paragrafi

**Cosa costruiamo.** Gli atti firmati digitalmente arrivano spesso come busta CAdES: il
documento e la firma in un file solo, `atto.pdf.p7m`. WordPress non conosce l'estensione
`.p7m`, e il componente comune deposita solo i tipi che l'installazione ammette: l'atto si
fermava con "il tipo del file non è fra quelli ammessi". Ora l'albo ammette le buste firmate
per i documenti dei suoi atti, caricati a mano o importati. Inoltre, quando un file viene
rifiutato per il tipo, il messaggio dell'importazione dice perché: un'estensione che il sito
non accetta, oppure un contenuto che non corrisponde al nome (per esempio un ".pdf" che
dentro è una pagina web).

**Come la costruiamo.** Una classe nuova, `FileFirmati`, accende due filtri **solo durante il
deposito di un documento dell'albo** e li spegne subito dopo: la libreria dei media del sito
resta com'era. Il primo aggiunge `p7m` ai tipi ammessi. Il secondo corregge il controllo del
contenuto di WordPress per la busta in formato testo (base64, con o senza intestazione PEM),
che WordPress legge come testo semplice e rifiuta; la si ammette solo se il contenuto ha
davvero la forma di una busta: in binario una sequenza ASN.1 con lunghezza in forma lunga, in
testo un base64 che decodifica a quella sequenza. Al download il file esce come
`application/octet-stream` da scaricare, perché il componente comune non lo conosce: è la via
prudente. Le copie oscurate dello storico e la sostituzione per oscuramento restano come sono,
perché una busta firmata non si oscura.

**Come si prova che funziona, e come si prova che il test è vero.** Si depositano una busta
binaria, una in testo con intestazione e una in testo senza: passano tutte. Un `.p7m` che non
è una busta (testo qualsiasi, testo che comincia con "0", HTML) è rifiutato, senza lasciare
niente. Fuori dal deposito `p7m` non è fra i tipi del sito (A-381). La spiegazione del rifiuto
nomina il tipo atteso e quello letto dal contenuto, o l'estensione non accettata (A-382).
Togliendo il filtro attorno al deposito, o ammettendo la lunghezza in forma breve, A-381
diventa rossa.

## Norme e fonti

- La busta CAdES con estensione `.p7m` è il formato della firma digitale in uso nella pubblica
  amministrazione (CAD, d.lgs. 82/2005, art. 24, e regole tecniche sulle firme): **citato a
  memoria**, non riletto per questa unità.
- La struttura della busta (sequenza ASN.1 in DER o BER, PEM con intestazione `-----BEGIN`)
  è **verificata** su buste generate con OpenSSL (`openssl cms -sign`, in DER e in PEM): il
  controllo le riconosce tutte e due, e rifiuta il PDF non firmato.
- Il controllo del contenuto di WordPress (`wp_check_filetype_and_ext`, con il rifiuto del
  testo semplice per un tipo che non sia testo) è **verificato** sul codice di WordPress.
- Il caso viene dalla prova d'importazione sulla copia (atto 29/2022 con un `.p7m`; atto
  201/2015 con un `.pdf` rifiutato).

## I nove punti, in breve

1. **File**: `includes/class-file-firmati.php` (nuova), `includes/class-documenti-atto.php`
   (il deposito passa da `FileFirmati::durante()`), `includes/class-importazione.php`
   (`spiega_tipo()`), `albo-pretorio-pa.php`, `tests/DocumentiAttoTest.php`.
2. **Requisito**: ALBO-35 e il deposito dei documenti dell'atto.
3. **Percorso**: chi carica un atto firmato lo carica come un PDF; all'importazione l'atto
   con la busta entra; un file rifiutato dice perché nell'elenco dei non riusciti.
4. **Dati**: nessuno nuovo.
5. **Permessi**: quelli del deposito, invariati.
6. **Guasti previsti**: un file qualsiasi rinominato `.p7m` (rifiutato, A-381); un testo che
   comincia con "0" scambiato per busta (rifiutato, A-381); l'estensione ammessa in tutto il
   sito (no, A-381).
7. **Prove**: A-381, A-382.
8. **Cosa non implementa**: non verifica la firma né il certificato, e non estrae il documento
   dalla busta: si pubblica il file firmato così com'è. Il rapporto a secco non prevede il
   rifiuto per tipo: lo spiega l'importazione, al deposito.
9. **Su un'installazione reale**: rilanciare l'importazione sulla copia; l'atto 29/2022 entra,
   e per il 201/2015 il motivo dice che cosa contiene davvero il file.

## Com'è andata

Come da piano.

| Guasto introdotto | Visto da |
|---|---|
| Il deposito senza `FileFirmati::durante()` | A-381 |
| La lunghezza in forma breve accettata | A-381 |
| La spiegazione non aggiunta al messaggio dell'importazione | A-382 |
| La spiegazione non calcolata nel deposito dell'importazione | A-382 |
