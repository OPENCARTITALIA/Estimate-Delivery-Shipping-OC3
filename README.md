# Estimate Delivery Shipping – OpenCart 3.x

**Versione revisione:** 1.1.0 · **Formato:** OCMOD · **Autore originale:** raikage – [informaticazone.it](https://www.informaticazone.it)

Estensione per OpenCart che mostra una **data stimata di spedizione** nella scheda prodotto e nella conferma dell'ordine. Calcola i giorni di preparazione, escludendo i giorni non lavorativi, le festività nazionali e le chiusure personalizzate. Non calcola la data di arrivo del corriere.

## Funzioni

- Scheda «Spedizione stimata» in Catalogo → Prodotti, con impostazioni per singolo articolo.
- Da 0 a 365 giorni lavorativi di preparazione; campo vuoto = stima disattivata per quel prodotto.
- Giorni non lavorativi selezionabili (sabato e domenica predefiniti per nuovi prodotti).
- Festività globali condivise fra tutti i prodotti e negozi; inserimento, rimozione e importazione per paese ISO e anno.
- API pubblica Nager.Date v4; importazione delle sole festività pubbliche nazionali. Le denominazioni API v4 sono in inglese. Importazione senza duplicati per data; un nome già presente non viene sostituito automaticamente.
- Festività aggiuntive per singolo prodotto (una data ISO YYYY-MM-DD per riga; accetta anche DD-MM-YYYY).
- Messaggio informativo in testo semplice (non HTML) e colore personalizzabile.
- Stima dinamica nella scheda prodotto, per articoli fisici con quantità positiva. Il messaggio personalizzato è mostrato insieme alla data.
- Salvataggio della data per riga d'ordine al momento della creazione dell'ordine via modello checkout standard, quando la quantità del prodotto è sufficiente; la conferma HTML usa tale valore storico, non una data ricalcolata al momento dell'invio.
- Interfaccia e diciture in italiano, inglese e greco (it-it, en-gb, el-gr). Il testo personalizzato è condiviso, non multilingua.
- Controlli di autorizzazione, token amministrativo, validazione di date e colore, escaping Twig, limite di durata API e HTTPS con verifica TLS.
- Tabelle create durante l'installazione, senza modifiche manuali al core. Prefisso DB_PREFIX dinamico.

## Compatibilità e requisiti

| Componente | Stato |
|---|---|
| OpenCart 3.0.4.1 | Versione di riferimento; punti OCMOD confrontati con i sorgenti ufficiali |
| OpenCart 3.0.3.7 / 3.0.3.x | Target secondario da verificare su staging (non certificato) |
| PHP | Codice scritto per PHP 7.3+; lint e test eseguiti con PHP 8.4.24. Testare con la versione PHP del proprio OpenCart |
| Database | MySQL/MariaDB supportato da OpenCart; utente con permessi di creazione tabelle e normale lettura/scrittura |
| Tema default | Punti Twig confrontati con la versione 3.0.4.1 |
| Journal3 e temi custom | Non verificati; possibile adattamento del template e della cache |
| OpenCart 4.x | Non compatibile |
| cURL e HTTPS in uscita | Necessari soltanto per importare festività tramite API |

Non è richiesto un account API per l'endpoint pubblico v4. L'importazione manuale è disponibile anche senza cURL. Le festività non vengono aggiornate automaticamente. Il calcolo usa il fuso orario PHP in uso durante la richiesta: configurarlo correttamente per il magazzino.

## Installazione

1. Eseguire un backup completo dei file e del database. Provare su un ambiente staging.
2. In admin aprire **Estensioni → Installer** e caricare `estimate_delivery_v1.1.0.ocmod.zip` (non lo ZIP dei sorgenti GitHub).
3. Aprire **Estensioni → Modifiche** e premere Aggiorna/Refresh. Verificare che «Estimate Delivery Shipping» sia attiva e consultare `ocmod.log` per eventuali ricerche non trovate.
4. Aprire **Estensioni → Estensioni**, scegliere **Moduli**, trovare «Spedizione stimata - Festività» e premere Installa.
5. Premere Modifica. Se compare il pulsante Inizializza, usarlo per creare le nuove tabelle e attivare il modulo.
6. Se necessario, in **Sistema → Utenti → Gruppi utenti** concedere Accesso e Modifica a `extension/module/estimate_delivery` al gruppo autorizzato.
7. Importare le festività del paese del magazzino (es. IT o GR) per l'anno corrente e, se necessario, per quello successivo. Non importare più paesi nello stesso calendario se non si desidera l'unione delle relative festività.
8. Aprire **Catalogo → Prodotti → Modifica → Spedizione stimata**. Inserire giorni, chiusure, messaggio e colore; salvare il prodotto.
9. Aggiornare le cache del tema (Dashboard → impostazioni sviluppatore, ove presenti). Con Journal3 svuotare anche la cache del tema.
10. Verificare la scheda prodotto e fare un ordine di prova con prodotti configurati e non configurati. Controllare anche l'email HTML e il log errori.

Il modulo non va aggiunto a un layout OpenCart: le visualizzazioni sono inserite mediante OCMOD.

## Esempio di configurazione

| Impostazione | Esempio |
|---|---|
| Giorni lavorativi | 2 |
| Giorni non lavorativi | Sabato, domenica |
| Festività aggiuntive | 2026-12-24 |
| Messaggio | La spedizione sarà affidata al corriere entro la data indicata, salvo imprevisti. |
| Colore | #218838 |

Esempio senza festività: ordine venerdì prima delle 17:00, 2 giorni di preparazione → martedì. Con 0 giorni e ordine venerdì alle 17:00 o dopo → lunedì. Se il lunedì è festivo → martedì.

### Regola di calcolo

Il cutoff è fissato alle **17:00** nel fuso orario PHP, come richiamato nel modulo originale. Il giorno 0 è il primo giorno lavorativo disponibile a partire da oggi (o da domani dopo le 17:00). Ogni giorno di preparazione aggiuntivo avanza di un giorno lavorativo. Non sono previste fasce orarie o cutoff diversi per prodotto. La stima non è una garanzia di spedizione/consegna.

## Aggiornamento dalla versione originale

- Effettuare backup. Disabilitare la vecchia modifica e aggiornare la cache OCMOD **prima** di installare la revisione. Evitare due modifiche concorrenti.
- La vecchia procedura di disinstallazione del modulo può eliminare `DB_PREFIX + holiday_dates`: non usarla prima di averne esportato i dati.
- Installare la nuova revisione. Se il modulo risulta già installato, aprire Modifica e premere Inizializza.
- La revisione usa nuove tabelle, lasciando intatte quelle precedenti. **Non è inclusa una migrazione automatica dei vecchi valori** perché il codice originale poteva salvare ID e date errati: ricontrollare e riconfigurare giorni, festività e messaggi dai dati esportati. Le date storiche degli ordini precedenti non vengono ricostruite.
- Non eliminare le tabelle precedenti finché non è stata verificata la nuova configurazione.

## Disinstallazione / rollback

Disinstallare il modulo da Estensioni → Moduli (la revisione disattiva lo stato ma conserva i dati), disabilitare/rimuovere la modifica OCMOD, aggiornare le modifiche e le cache. Se necessario disinstallare il pacchetto da Installer dopo il backup. Le nuove tabelle restano per consentire il ripristino; rimuoverle manualmente solo se si desidera cancellare definitivamente configurazioni e storico. Non eliminare tabelle core.

## Struttura

```text
install.xml
upload/
  admin/controller/extension/module/estimate_delivery.php
  admin/language/{it-it,en-gb,el-gr}/extension/module/estimate_delivery.php
  admin/view/template/extension/module/estimate_delivery.twig
  system/library/estimate_delivery.php
tests/calendar.php
README.md
CHANGELOG.md
```

Tabelle aggiuntive (il prefisso effettivo è quello del negozio, non necessariamente `oc_`):

| Tabella | Scopo |
|---|---|
| `estimate_delivery_product` | Regole per prodotto |
| `estimate_delivery_holiday` | Calendario globale, data univoca |
| `estimate_delivery_order` | Data storica per order_product_id |

## Verifiche svolte

- Validità XML; 12 operazioni OCMOD; controllo sintattico PHP dei file e dei blocchi inseriti in metodi sintetici.
- 25 test automatici del calcolo e della validazione, incluso cutoff, weekend, cambio anno, anno bisestile, date non valide, duplicati e tutti i giorni chiusi.
- Confronto manuale degli ancoraggi con [OpenCart 3.0.4.1](https://github.com/opencart/opencart/tree/3.0.4.1/upload).
- Contratto API confrontato con la [documentazione Nager.Date v4](https://github.com/nager/Nager.Date/blob/main/doc/examples/rest-api.md).

Per rieseguire i test da terminale, nella cartella sorgente:

```bash
php tests/calendar.php
```

Non è stata eseguita una vera installazione con OpenCart/MySQL, né una chiamata live all'API dal server di test. Non sono stati verificati Journal3, checkout di terze parti (Kustom, Viva, ecc.), Twig in esecuzione o SMTP. Le stime dipendono dalla quantità generale del prodotto, non dalla disponibilità delle singole opzioni, dalle prenotazioni di stock o dal corriere. Gli ordini creati/modificati da percorsi diversi dal metodo standard `addOrder` potrebbero non avere la stima storica. Le regole non vengono copiate automaticamente quando si duplica un prodotto. La cache di temi di terze parti può rendere obsoleta la data: verificare che la sezione non sia servita da una cache persistente.

## Crediti e licenza

Autore originale indicato nell'XML: **raikage – www.informaticazone.it**. La versione 1.1.0 è una revisione correttiva del pacchetto fornito. Nel pacchetto originale non è presente una licenza esplicita: non viene attribuita una nuova licenza. Prima di pubblicare i sorgenti in un repository pubblico o distribuirli, verificare i diritti con il titolare del codice. Conservare i crediti originali.
