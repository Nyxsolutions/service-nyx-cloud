# Gestionale servizi clienti

Nuovo progetto Laravel, sviluppato in un ambiente Docker locale compatibile con OrbStack. Il progetto e il database di produzione restano separati.

## Avvio locale

```bash
docker compose up -d --build
```

Applicazione: http://localhost:8089  
Database locale: `127.0.0.1:33069`

Al primo avvio, creare Laravel nella cartella `src` con Composer nel container. Poi copiare `.env.example` in `.env`, impostare `DB_HOST=db`, `DB_DATABASE=gestion_nuovo`, `DB_USERNAME=gestion_nuovo`, `DB_PASSWORD=gestion_nuovo_local` e generare la chiave Laravel.

Le credenziali MariaDB in `docker-compose.yml` sono esclusivamente per lo sviluppo locale. Non usare questo file come configurazione di produzione.

## Regole dati

- Nessuna connessione alla produzione durante lo sviluppo.
- Le importazioni devono conservare fonte, identificativi esterni e data di importazione.
- Register e CookieScript: un record attivo assente dall'export completo viene archiviato, mai cancellato.
- Aruba PEC: si archivia una casella già censita solo quando lo stato nell'Excel è `DISDETTO`; la certificazione del dominio resta separata.
- Le associazioni dubbie restano visibili per verifica manuale.

## Git e produzione

Il repository GitHub e le istruzioni di deploy per `service.nyx.cloud` sono in [DEPLOY_SERVER_GIT.md](DEPLOY_SERVER_GIT.md). L'importazione iniziale del database è una procedura una tantum, separata dal deploy ricorrente.
