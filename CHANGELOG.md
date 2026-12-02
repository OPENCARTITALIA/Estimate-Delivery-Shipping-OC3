# Changelog

## 1.1.0 – Revisione correttiva

- XML convertito in OCMOD con name, code, version, author, link e posizioni corrette.
- Salvataggio prodotto dopo validazione e creazione effettiva del product_id.
- Calcolo condiviso DateTimeImmutable, giorni non lavorativi e festività globali/locali; cutoff 17:00 applicato realmente.
- Form di configurazione e calendario amministrativo rinnovati; richieste POST con user_token e permessi; rimossi endpoint AJAX insicuri.
- API Nager.Date v4, paese e anno selezionabili, timeout, convalida risposta, deduplicazione.
- Snapshot per riga ordine, eliminato merge posizionale delle date; nessuna modifica alle colonne o ai totali del template email.
- Testo semplice con escaping, colore verificato; interfaccia italiana, inglese, greca.
- Nuove tabelle con prefisso dinamico; disinstallazione conservativa. Le vecchie tabelle non sono migrate automaticamente.
- Test automatici e README inclusi nei sorgenti.
