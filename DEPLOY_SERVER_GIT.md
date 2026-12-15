# Git e deploy VPS · service.nyx.cloud

## Repository

Repository GitHub: `https://github.com/Nyxsolutions/service-nyx-cloud.git`.
Il remote locale `origin` usa questo URL. Sul VPS, per usare la Deploy Key, clonare la forma SSH equivalente:

```bash
git clone git@github.com:Nyxsolutions/service-nyx-cloud.git repo
```

## Struttura prevista su Plesk

```text
/var/www/vhosts/service.nyx.cloud/
├── app/       # copia live Laravel, non contiene .git
└── repo/      # repository Git
```

Impostare il document root del dominio su `app/public`. Il percorso live può essere cambiato con `DEPLOY_APP_DIR`, ma il valore predefinito è `../app` rispetto alla cartella `repo`.

## Login interno

Prima del primo deploy con login genera l'hash in locale con `php artisan internal:password-hash` nel container app. La password viene richiesta senza mostrarla. Configura l'hash sul VPS prima di eseguire il deploy.

Nel `.env` di produzione imposta `INTERNAL_PASSWORD_HASH` con l'hash tra **apici singoli** (per preservare i caratteri `$`) e `SESSION_DRIVER=file`. Non inserire la password in chiaro nel file. Non sono necessarie migrazioni. Dopo il deploy verifica login e logout da un IP autorizzato.

## Restrizione IP

L'applicazione è autorizzata solo da questi IP:

- `79.11.246.125`
- `85.122.226.42`

Il middleware Laravel applica la lista configurata in `APP_ALLOWED_IPS` e restituisce `403` agli altri indirizzi. `local` e `testing` restano accessibili per sviluppo e test.

In Plesk, aggiungere anche una barriera Nginx in **Apache & nginx Settings → Additional nginx directives**:

```nginx
allow 79.11.246.125;
allow 85.122.226.42;
deny all;
```

Il blocco Nginx è il livello perimetrale; il middleware Laravel è la seconda protezione. Dopo la configurazione, verificare l'accesso da entrambi gli IP consentiti e il `403` da una rete non autorizzata. Se Plesk inoltra al PHP un IP proxy invece dell'IP visitatore, configurare correttamente il real-IP/trusted proxy in Plesk prima di attivare il middleware; non fidarsi di `X-Forwarded-For` da proxy non noti.

## Primo avvio e import DB una tantum

Il primo rilascio richiede il trasferimento del database Docker locale, già popolato. Questo passaggio è separato dallo script di deploy e non va ripetuto a ogni aggiornamento.

1. In Plesk creare un database e un utente **dedicati alla nuova app**. Sul VPS preparare la cartella live e copiare il codice iniziale, senza `.env`:

```bash
cd /var/www/vhosts/service.nyx.cloud
mkdir -p app
rsync -a --exclude='.env*' repo/src/ app/
cp repo/src/.env.example app/.env
```

2. Modificare `app/.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://service.nyx.cloud`, host/credenziali del DB Plesk e `APP_ALLOWED_IPS=79.11.246.125,85.122.226.42`. Usare un database nuovo e vuoto; impostare anche la document root Plesk su `app/public`.
3. Conservare in modo sicuro la `APP_KEY` del `.env` locale e usarla nel `.env` VPS: `Server.plesk_password` è cifrata con quella chiave. Non pubblicare né committare `.env`, dump SQL o chiavi.
4. Esportare il database locale in un file compresso fuori dal repository, poi trasferirlo via SSH/SCP. Esempio dal progetto locale:

```bash
set -o pipefail
docker compose exec -T db sh -lc 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" --single-transaction --routines --triggers "$MARIADB_DATABASE"' | gzip > /tmp/service-nyx-cloud-initial.sql.gz
```

5. Trasferire il dump con `scp`, poi importarlo **una sola volta** nel database Plesk dedicato e vuoto, usando `mariadb`/`mysql` con password richiesta interattivamente. Non usare un DB di un'altra applicazione e non importare sopra tabelle già esistenti: fermarsi e verificare prima.

```bash
scp /tmp/service-nyx-cloud-initial.sql.gz UTENTE_VPS@service.nyx.cloud:/tmp/
# Sul VPS, sostituire i segnaposto e inserire la password quando richiesta:
gzip -dc /tmp/service-nyx-cloud-initial.sql.gz | mariadb --host=HOST_DB --user=UTENTE_DB -p NOME_DB
```

6. Dopo aver verificato tabelle e dati, eliminare in sicurezza il dump temporaneo da Mac e VPS. Eseguire il deploy del codice; controllare accesso, Plesk e importazioni.

Non eseguire `migrate`, `migrate:fresh`, `db:seed`, `db:wipe` o import di dump nello script ricorrente. Le modifiche future allo schema dovranno avere una procedura separata, verificata e approvata prima dell'esecuzione.

## Deploy ricorrente

Lo script `scripts/deploy-from-git.sh` aggiorna solo il codice. Preserva `.env`, `storage`, cache runtime e file SQLite; installa Composer/npm, compila gli asset e pulisce/ricrea **solo cache su filesystem**. Non usa `optimize:clear` perché il cache store può essere configurato su database.

Dopo aver clonato il repository e preparato `app/` con `.env` e database importato, il comando VPS sarà:

```bash
cd /var/www/vhosts/service.nyx.cloud/repo && bash scripts/deploy-from-git.sh
```

Lo script rifiuta il deploy se `.env` non è in `production`, se mancano gli IP ammessi, se il repository ha modifiche locali o se `app/artisan` non esiste. Non esegue alcuna query o modifica al database.

Requisiti sul VPS: `git`, una Deploy Key GitHub, `rsync`, PHP/Composer, Node 22/npm. Se Node è gestito con nodenv, lo script seleziona Node 22.
