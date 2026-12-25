# Betriebsprotokoll Vereins-Cockpit

Dieses Protokoll hält jede Einrichtung und Änderung am Server und an der Infrastruktur fest.

## Regeln

- Ein Eintrag pro Schritt, neue Einträge immer unten anfügen. Bestehende Einträge nicht umschreiben.
- Keine Passwörter, Tokens oder privaten Schlüssel. Befehle ohne geheime Werte.
- Änderungen an Systemdateien werden zusätzlich automatisch durch etckeeper in `/etc` als Git-Verlauf festgehalten (Befehl: `sudo etckeeper vcs log --oneline`).
- Konfigurationsdateien, die im Repository unter `deploy/` liegen, sind der Sollstand. Abweichungen auf dem Server sind ein Fehler, bis sie hier nachgezogen wurden.

## Vorlage für neue Einträge

```
### JJJJ-MM-TT, Kurztitel
- **Ziel:** Was sollte erreicht werden?
- **Schritte:** Befehle oder Vorgehen (ohne Geheimnisse)
- **Ergebnis:** Was ist passiert, was wurde geprüft?
- **Betroffene Dateien:** Pfade auf dem Server bzw. im Repository
- **Asana:** Task-ID, falls zutreffend
```

## Einträge

### 2026-12-10, Server bereitgestellt und abgesichert
- **Ziel:** Betriebsbereiten Server für das Vereins-Cockpit aufsetzen.
- **Schritte:** VPS M+ bei IONOS bestellt (Ubuntu 24.04, Standort Deutschland). Anmeldung per SSH-Schlüssel, Root-Login per Passwort deaktiviert, Benutzer `markus` mit sudo angelegt. Firewall (ufw) mit OpenSSH, 80 und 443 aktiviert.
- **Ergebnis:** Anmeldung per Schlüssel ohne Passwort erfolgreich. Firewall aktiv.
- **Betroffene Dateien:** `/etc/ssh/sshd_config.d/99-vc-hardening.conf`

### 2026-12-10, Stack installiert
- **Ziel:** Laufzeitumgebung für die Anwendung.
- **Schritte:** Nginx, PHP 8.3-FPM mit Erweiterungen, MariaDB 10.11 installiert. `mysql_secure_installation` ausgeführt.
- **Ergebnis:** PHP 8.3.6 läuft, MariaDB aktiv.

### 2026-12-10, Datenbank angelegt
- **Ziel:** Eigene Datenbank und Benutzer für die Anwendung.
- **Schritte:** Datenbank `vc_app` (utf8mb4) und Benutzer `vc_app` mit Rechten nur auf `vc_app` angelegt.
- **Ergebnis:** Login als `vc_app` erfolgreich, `SELECT 1` liefert Ergebnis.

### 2026-12-11, Domains und HTTPS
- **Ziel:** Öffentliche Erreichbarkeit unter eigener Domain mit Verschlüsselung.
- **Schritte:** Domains `vereinscockpit.app` (Hauptdomain) und `vc-verein.de` (Weiterleitung) bei IONOS gesichert. A-Records für `@` und `www` auf 212.227.135.53 gesetzt. Nginx-Konfiguration `vereins-cockpit` aktiviert, Standard-Site deaktiviert. Certbot für alle vier Namen ausgeführt.
- **Ergebnis:** Alle vier Namen über HTTPS erreichbar, Weiterleitung aktiv.
- **Betroffene Dateien:** `/etc/nginx/sites-available/vereins-cockpit`

### 2026-12-11, Tägliche Datenbanksicherung
- **Ziel:** Schutz vor Datenverlust.
- **Schritte:** Skript `/usr/local/bin/vc-backup.sh` angelegt, Cron-Job `/etc/cron.d/vc-backup` für 03:30 Uhr. Aufbewahrung 14 Tage. Testlauf erfolgreich.
- **Ergebnis:** Erste Sicherung erstellt. Hinweis: Sicherungen liegen nur auf dem Server, eine externe Kopie fehlt noch.
- **Betroffene Dateien:** `/usr/local/bin/vc-backup.sh`, `/etc/cron.d/vc-backup`, `/var/backups/vc/`

### 2026-12-11, Automatische Sicherheitsupdates und Änderungsprotokoll
- **Ziel:** Systempflege ohne manuellen Aufwand, Nachvollziehbarkeit von Änderungen.
- **Schritte:** `unattended-upgrades` installiert und konfiguriert. `etckeeper` installiert, `/etc` unter Git gestellt, Ausgangszustand committet.
- **Ergebnis:** Dienst aktiv, Konfiguration in `20auto-upgrades` geprüft (beide Werte auf 1). Verlauf per `sudo etckeeper vcs log --oneline` abrufbar.
- **Betroffene Dateien:** `/etc/apt/apt.conf.d/20auto-upgrades`, `/etc/.git` (durch etckeeper)

### 2026-12-11, Deployment-Benutzer und GitHub-Anbindung
- **Ziel:** Automatisches Ausrollen des Codes, ohne dass ein Mensch sich auf dem Server anmelden muss. Jede Veröffentlichung braucht eine Freigabe.
- **Schritte:** Benutzer `deploy` ohne Passwort und ohne sudo auf dem Server angelegt. Webverzeichnis `/var/www/vereins-cockpit` dem Benutzer `deploy` (Gruppe `www-data`) zugeordnet. Schlüsselpaar `vc_deploy` nur für GitHub erzeugt, öffentlicher Teil auf dem Server hinterlegt. Server-Host-Schlüssel per Fingerprint gegenüber der ersten Anmeldung geprüft. GitHub-Secrets `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`, `DEPLOY_HOST`, `DEPLOY_USER` angelegt. Workflow `.github/workflows/deploy.yml` per Weboberfläche angelegt, Umgebung `production` mit Freigabe durch den Betreiber.
- **Ergebnis:** Anmeldung als `deploy` per Schlüssel erfolgreich.
- **Betroffene Dateien:** `/home/deploy/.ssh/authorized_keys`, `/var/www/vereins-cockpit`, `.github/workflows/deploy.yml` (Repository)

### 2026-12-11, Erster Deployment-Lauf
- **Ziel:** Prüfen, ob der Weg Repository → Freigabe → Server funktioniert.
- **Schritte:** Testseite `web/index.php` im Repository angelegt. Workflow „Deploy“ manuell gestartet, Lauf in Umgebung `production` vom Betreiber freigegeben.
- **Ergebnis:** Lauf erfolgreich (Dauer 1 Minute 14 Sekunden). `https://vereinscockpit.app` zeigt die Testseite über HTTPS.
- **Betroffene Dateien:** `web/index.php` (Repository), `/var/www/vereins-cockpit/public/index.php` (Server)

### 2026-12-11, Asana-Stand aktualisiert und Protokoll-Agent
- **Ziel:** Asana spiegelt den tatsächlichen Stand. Protokoll-Agent für die Dokumentation einrichten.
- **Schritte:** Aufgaben „Eigenen Server beschaffen“, „Produkt-Domain registrieren“ und „Server absichern“ als erledigt markiert. Notizen zu den Aufgaben „Automatisches Backup“ (Wiederherstellungstest und externe Kopie offen) und „Deployment-Skript“ (Datenbankänderungen offen) ergänzt. Aufgabe zur Klärung des Protokoll-Agenten angelegt. Protokoll-Agent unter dem Dienst-Account „VC Automation“ angelegt: Lesen scheitert, weil der Dienst-Account keine GitHub-Verbindung sieht. Lesetest unter dem eigenen Konto erfolgreich.
- **Ergebnis:** Asana aktuell. Der Dienst-Account-Agent ist noch aktiv und wird nach Ersatz deaktiviert. Die Berechtigung des Dienst-Accounts ist offen.
- **Betroffene Dateien:** `docs/BETRIEB.md`
- **Asana:** 1221371412504871, 1221371201525300, 1221371282003611 (erledigt); 1221371281988649, 1221371147535969 (Notiz); 1221430602517364 (neue Aufgabe zur Klärung)

### 2026-12-11, Wiederherstellungstest Datenbanksicherung
- **Ziel:** Prüfen, ob die tägliche Sicherung importierbar ist.
- **Schritte:** Neueste Sicherung `vc_app_2026-12-11_1014.sql.gz` in Testdatenbank `vc_restore_test` eingespielt, Tabellen verglichen, Testdatenbank gelöscht. Dateirechte auf 600 gesetzt. Zeile `umask 077` im Skript auf dem Server ergänzt.
- **Ergebnis:** Import Exit-Code 0, Drop Exit-Code 0. Beide Datenbanken ohne Tabellen, daher ist nur die technische Lesbarkeit geprüft, nicht der Datenstand. Wiederholung des Tests, sobald Tabellen mit Daten existieren.
- **Betroffene Dateien:** `/usr/local/bin/vc-backup.sh`, `/var/backups/vc/*.sql.gz`, `deploy/backup/vc-backup.sh` (Repository, Commit 17a3aad)
- **Asana:** 1221371281988649 (Backup, Wiederherstellungstest als Notiz ergänzt)

### 2026-12-12, Staging-Einrichtung test.vereinscockpit.app
- **Ziel:** Testumgebung auf demselben Server, getrennt von der Produktion. Die Live-Seite bleibt unverändert.
- **Schritte:** DNS für `test.vereinscockpit.app` per nslookup auf 212.227.135.53 geprüft. Datenbank `vc_staging` mit eigenem Benutzer angelegt. Zugangsschutz per htpasswd eingerichtet. Nginx-Konfiguration `vc-staging` aus `deploy/nginx/vc-staging.conf` in `sites-available` abgelegt, Link in `sites-enabled` gesetzt, `nginx -t` erfolgreich. Zertifikat per Certbot ausgestellt. GitHub-Environment `staging` mit Secret `STAGING_DB_PASSWORD`, Branch-Beschränkung auf `main`, ohne Reviewer. Workflow `.github/workflows/deploy-staging.yml` über Pull Request #1 in `main` übernommen.
- **Ergebnis:** Zertifikat gültig bis 12.03.2027, Erneuerung über Certbot eingerichtet. Workflow „Deploy Staging“ manuell gestartet, Läufe #1 und #2 erfolgreich. `index.php` liegt auf dem Server unter `/var/www/vc-staging/public/`. Sichtprüfung: Passwortschutz und Testseite erreichbar, Live-Seite unverändert.
- **Offen:** Secrets `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`, `DEPLOY_USER`, `DEPLOY_HOST` im Environment `staging` nachprüfen, falls nicht im Lauf bereits verwendet. Node-20-Warnung bei `actions/checkout@v4` beobachten.
- **Betroffene Dateien:** `/etc/nginx/sites-available/vc-staging`, `/etc/nginx/sites-enabled/vc-staging`, `/var/www/vc-staging/public/`, `deploy/nginx/vc-staging.conf` und `.github/workflows/deploy-staging.yml` (Repository)

### 2026-12-17, Nginx: Kern- und Bibliotheksdateien gesperrt
- **Ziel:** `web/kern/` und `web/admin/*_lib.php` dürfen über den Webserver nicht erreichbar sein (Konzept Abschnitt 5.8). Der Sicherheitscheck aus PR #59 hatte den Befund gemeldet.
- **Schritte:** In `deploy/nginx/vc-staging.conf` und `deploy/nginx/vereins-cockpit.conf` die Blöcke `location ^~ /kern/` und `location ~ _lib\.php$` mit `return 404` und `deny all`; als Pull Request #58 nach `staging` gemergt. Auf dem Testserver `/etc/nginx/sites-available/vc-staging` angepasst: im bereits vorhandenen `/kern/`-Block die Zeile `return 404;` ergänzt, den `_lib`-Block vor `location ~ \.php$` eingefügt, sonst nichts verändert. Sicherungen unter `/root/vc-staging.bak-2026-12-17` und `/root/vc-staging.bak-vor-edit`, danach `nginx -t` und `systemctl reload nginx`.
- **Ergebnis:** `/kern/vereinsdaten.php`, `/kern/logo.php`, `/admin/anmeldung_lib.php` und `/admin/stammdaten_lib.php` liefern 404, auch ohne gültige Zugangsdaten (die Sperre greift vor der Passwortabfrage). Startseite, Anmeldung und Adminbereich bleiben erreichbar, im Browser durch den Betreiber bestätigt. Die Produktionskonfiguration ist im Repository ebenfalls gesperrt, auf dem Produktionsserver aber noch nicht eingespielt.
- **Betroffene Dateien:** `deploy/nginx/vc-staging.conf`, `deploy/nginx/vereins-cockpit.conf`, `/etc/nginx/sites-available/vc-staging`
- **Asana:** 1221584150743448, 1221439299474438

### 2026-12-18, Sicherung erweitert: beide Datenbanken, Prüfung, Wächter
- **Ziel:** `vc_staging` mitsichern, Scheinsicherungen ausschließen und einen Ausfall bemerken, obwohl auf dem Server kein Mailversand existiert.
- **Schritte:** `vc-backup.sh` umgebaut: Schleife über `vc_app` und `vc_staging`, Schreiben in eine `.tmp`-Datei, Prüfung auf gültiges gzip und Mindestgröße (200 Bytes), erst dann `mv`; Aufräumen je Datenbank; Frischeprüfung 36 Stunden; Exit-Code 1 bei jedem Zweifel. Cron auf `MAILTO=root` und Umleitung nur von stdout umgestellt. Neu: Statusdatei `/var/lib/vc-backup/status` (644, `root:root`) mit Datum, Zeit und Zustand, geschrieben im Erfolgs- und im Fehlerfall. Neuer Schritt „Sicherung pruefen (Status und Alter)“ in `.github/workflows/deploy-staging.yml`, der per SSH die Statusdatei liest und den Deploy scheitern lässt, wenn sie fehlt, nicht `OK` ist oder die Sicherung älter als 36 Stunden ist. Pull Requests #60, #61, #62.
- **Ergebnis:** Erster Lauf von Hand: `OK: vc_app … (527 Bytes)` und `OK: vc_staging … (1906 Bytes)`, Exit 0, Statusdatei `2026-12-18 08:24:37 OK`. Wiederherstellung durchgespielt: `vc_staging_2026-12-18_0824.sql.gz` in die Wegwerf-Datenbank `vc_restore_test` eingespielt, 5 Tabellen in beiden Datenbanken, keine fehlende Tabelle, `kern_vereinsdaten` 4 zu 4, danach gelöscht. Deploy-Lauf #28 grün, inklusive Statusprüfung. Kein MTA vorhanden (`command -v sendmail mail mailx` ohne Treffer), deshalb läuft die Alarmierung über den Pipeline-Wächter, nicht über Mail.
- **Beinahe-Fehler, festgehalten:** Der erste Wiederherstellungsversuch meldete „Import ok“, obwohl nichts importiert worden war – `zcat` durfte die root-Datei nicht lesen und lieferte leere Eingabe, `mysql` endete mit 0. Aufgefallen ist es nur durch Prüfen der Tabellenzahl. Regel daraus: das Ergebnis prüfen, nicht die Quittung.
- **Offen:** externe Kopie der Sicherung (gleiches Laufwerk wie die Daten), eigenes nur lesendes Datenbankkonto statt `root`, Mailversand über msmtp nach der Lettermint-Einrichtung.
- **Betroffene Dateien:** `deploy/backup/vc-backup.sh`, `deploy/backup/vc-backup.cron`, `.github/workflows/deploy-staging.yml` (Repository); `/usr/local/bin/vc-backup.sh`, `/etc/cron.d/vc-backup`, `/var/backups/vc/`, `/var/lib/vc-backup/status` (Server)
- **Asana:** 1221371281988649, 1221371147627445 (Meilenstein), 1221650738029303 (externe Kopie), 1221650732528965 (msmtp)

### 2026-12-18, Produktion: Konfiguration getrennt, Sperren gesetzt, Migrationen gelaufen
- **Ziel:** `vereinscockpit.app` sollte die Anwendung zeigen, mit eigener Datenbank (`vc_app`) und eigener Konfiguration. Bis dahin lasen Test und Produktion dieselben drei Dateien unter `/etc/vc/`, alle mit `DB_NAME=vc_staging`.
- **Schritte:** Nginx-Sperren `location ^~ /kern/` und `location ~ _lib\.php$` in `/etc/nginx/sites-available/vereins-cockpit` ergänzt, beide vor `location ~ \.php$`; `nginx -t`, reload. `/etc/vc-prod/` angelegt und `DB_NAME=vc_app` gesetzt (Verzeichnis 755 root:root; `web-db.env` und `admin-db.env` 640 root:www-data; `anlegen-db.env` 600 root:root – wie unter `/etc/vc`). Datenbankrechte für `vc_web`, `vc_admin` und `vc_anlegen` auf `vc_app` ergänzt, die Rechte auf `vc_staging` bleiben. Im PHP-Block der Produktion `fastcgi_param VC_CONFIG_DIR /etc/vc-prod;` ergänzt. Pull Requests #67 (Code und Konzept) und #68 (`staging` nach `main`), Deploy-Lauf #4 nach Freigabe durch den Betreiber. Admin-Konto mit `VC_CONFIG_DIR=/etc/vc-prod` in `vc_app` angelegt.
- **Ergebnis:** Die vier Sperren liefern 404 (`/kern/vereinsdaten.php`, `/kern/logo.php`, `/admin/anmeldung_lib.php`, `/admin/stammdaten_lib.php`), `/admin/login.php` und `/` liefern 200. `SHOW TABLES FROM vc_app` zeigt fünf Tabellen, `kern_vereinsdaten` ist leer. Die Startseite zeigt den Platzhalter „Ihr Verein“, also die Produktionsdatenbank; die Anmeldung mit dem neuen Konto funktioniert. `vc_staging` bleibt unverändert.
- **Beobachtung, festgehalten:** Nach dem ersten Setzen von `DB_NAME=vc_app` stand in `/etc/vc-prod/web-db.env` wieder `vc_staging`, die Produktion zeigte dadurch kurzzeitig die Testdaten („SV Hafenmoor 1927 e.V.“). Aufgefallen ist das erst beim Abgleich über die Anwendung selbst (aufgelöster Pfad, `DB_NAME` und tatsächlich gelesener Wert), nicht beim Prüfen der Datei. Regel daraus: nach dem Setzen einer Umgebungs-Konfiguration die Wirkung über die Anwendung prüfen, nicht nur den Dateiinhalt.
- **Offen:** Dass die Zeile zurückgesprungen ist, ist belegt; der Auslöser dafür nicht. Beobachten, ob es erneut auftritt; ein Prüfschritt dafür im Deployment wäre sinnvoll. Während der Umstellung war die Produktionsseite zeitweise mit `return 503` gesperrt.
- **Betroffene Dateien:** `/etc/nginx/sites-available/vereins-cockpit`, `/etc/vc-prod/web-db.env`, `/etc/vc-prod/admin-db.env`, `/etc/vc-prod/anlegen-db.env` (Server); `deploy/nginx/vereins-cockpit.conf`, `web/kern/vereinsdaten.php`, `web/admin/anmeldung_lib.php`, `deploy/admin_anlegen.php` (Repository); `/var/www/vereins-cockpit/public/` (Server)
- **Asana:** 1221584150743448, 1221371147627445

## Hinweis: Anführungszeichen in der Konfigurationsdatei

Der Konfig-Leser der Anmeldung entfernt ein umschließendes Paar einfacher oder doppelter Anführungszeichen. Ein Passwort, das am Anfang und am Ende dasselbe Anführungszeichen trägt, wird dadurch verändert. Bei der Einrichtung der Konfigurationsdatei daher auf Anführungszeichen am Rand des Passworts achten.

### 2026-12-20, P1-03 gemergt: Ausnahme Anmeldeversuche beendet, Rechte Seitentexte auf Staging
- **Ziel:** Direkten Schreibzugriff des Adminbereichs auf `kern_admin_anmeldeversuche` beenden (P1-03). Fehlende Datenbankrechte für Seitentexte und Aktuelles auf dem Test-Server nachtragen.
- **Schritte:** P1-03 als Pull Request #78 gemergt (Merge `d129dc4`). Lauf „Deploy Staging“ 32 grün. Rechte für `kern_seitentexte`, `kern_seitentexte_protokoll` und `kern_aktuelles` auf `vc_staging` nachträglich vergeben. Rechte von `vc_admin` auf `kern_admin_anmeldeversuche` per `SHOW GRANTS` auf dem Testserver geprüft.
- **Ergebnis:** Die Ausnahme für den direkten Schreibweg ist beendet. Der Schreibweg ist `web/kern/anmeldeversuche.php`. `vc_admin` behält SELECT und INSERT auf `kern_admin_anmeldeversuche`, weil die Ratenbremse vor der Anmeldung und damit vor dem Benutzerkontext greifen muss; ein Rechteentzug würde die Anmeldung unbrauchbar machen. Speichern in `admin/inhalte.php` auf dem Test-Server ist durch die nachgetragenen Rechte behoben.
- **Betroffene Dateien:** `web/kern/anmeldeversuche.php`, `docs/KONZEPT.md`, `docs/BETRIEB.md` (Repository); Datenbankrechte auf `vc_staging` (Server)
- **Asana:** 1221581348551454 (P1-03), 1221371281974180 (P2-03)

### 2026-12-20, Benutzerverwaltung im Adminbereich: Rechte vergeben, Anmeldeweg festgehalten
- **Ziel:** Admin-Konten im Adminbereich verwalten können (M2-02), statt nur per Kommandozeile über `deploy/admin_anlegen.php`.
- **Schritte:** Pull Request #90 nach `staging` gemergt. Der anschließende Test-Deploy hat `db/migrations/0006_admin_benutzer_protokoll.sql` angewendet (belegt: die Protokolltabelle wird von der Anwendung beschrieben). Danach Datenbankrechte für `vc_admin` auf `vc_staging` vergeben, durch den Betreiber, Ergebnis geprüft. Anmeldung dafür (ab jetzt immer so beschrieben):

  ```bash
  ssh markus@212.227.135.53
  sudo mysql
  ```

  Dann:

  ```sql
  GRANT SELECT, INSERT, UPDATE ON vc_staging.kern_admin_benutzer
    TO 'vc_admin'@'localhost';
  GRANT SELECT, INSERT ON vc_staging.kern_admin_benutzer_protokoll
    TO 'vc_admin'@'localhost';
  FLUSH PRIVILEGES;
  ```

  Kontrolle per `SHOW GRANTS FOR 'vc_admin'@'localhost';`.
- **Neue Regel, ab jetzt gültig:** Anleitungen für Datenbankänderungen beginnen mit dem vollständigen Anmeldebefehl (`ssh markus@…`, dann `sudo mysql`), nicht mit einem Platzhalter. Zum Anmeldeweg selbst, damit niemand ihn falsch übernimmt: Der Eintrag vom 10.12.2026 meint mit „Root-Login per Passwort deaktiviert“ den SSH-Zugang, nicht MariaDB. Für MariaDB gilt hier: `mysql -u root -p` ist nicht der Weg, `sudo mysql` funktioniert, weil MariaDB root über `unix_socket` hereinlässt. Belegt ist das durch die erfolgreiche Rechtevergabe; ein Protokolleintrag zum Datenbank-Login selbst fehlte bisher und steht deshalb hier.
- **Ergebnis:** Anlegen, Passwort setzen, Deaktivieren und Aktivieren funktionieren auf dem Testserver, durch den Betreiber bestätigt. Die Änderungen stehen in `kern_admin_benutzer_protokoll`, ohne Passwörter und ohne Hashes. `web/admin/benutzer.php` ist über den Adminbereich erreichbar.
- **Offen:** Die Ausnahme `vc_anlegen` (`deploy/admin_anlegen.php`) besteht weiter; eigene Aufgabe M2-08. Die Rechte auf `vc_app` (Produktion) werden erst mit der Übernahme nach `main` vergeben, die Datenbankrechte für `vc_admin` sind das Werkzeug der Kern-Schnittstelle `web/kern/benutzer.php` und kein eigener Schreibweg. Das Label `geprüft` war am Pull Request nie gesetzt; der Merge nach `staging` erfolgte trotzdem.
- **Betroffene Dateien:** `db/migrations/0006_admin_benutzer_protokoll.sql`, `web/kern/benutzer.php`, `web/admin/benutzer.php`, `web/kern/konto_aktiv.php`, `web/admin/anmeldung_lib.php`, `tests/benutzer_test.php` (Repository); Datenbankrechte auf `vc_staging` (Server)
- **Asana:** 1221684822256834 (M2-02), 1221685814348286 (M2-08)

### 2026-12-24, Rechte für Staging geprüft und nachgetragen
- **Ziel:** Datenbankrechte von `vc_admin` auf `vc_staging` auf Vollständigkeit prüfen und fehlende Rechte nachtragen.
- **Schritte:** `SHOW GRANTS FOR 'vc_admin'@'localhost';` auf `vc_staging` geprüft. Fehlend waren: SELECT, INSERT, UPDATE auf `vc_staging.kern_admin_benutzer`; SELECT, INSERT auf `vc_staging.kern_admin_benutzer_protokoll`; SELECT, INSERT, UPDATE auf `vc_staging.kern_module_freischaltung`. Nachtrag durch den Betreiber, danach erneute Prüfung per `SHOW GRANTS`.
- **Ergebnis:** Alle genannten Rechte sind vorhanden. Lesegrants für das Dashboard-Protokoll (Personen, Seitentexte, Vereinsdaten) sind vorhanden.
- **Betroffene Dateien:** `deploy/rechte/2026-12-23_modulschnittstelle.sql`, `deploy/rechte/2026-12-24_rollen.sql`, `deploy/rechte/2026-12-23_dashboard_protokoll_lesen.sql` (Repository)

### 2026-12-24, Prüfung der Testseite test.vereinscockpit.app
- **Ziel:** Adminbereich, Protokollanzeige und Dashboard auf der Testseite prüfen.
- **Schritte:** Sichtprüfung im Browser durch den Betreiber: Anmeldung im Adminbereich, Protokollanzeige, Aufruf von `/kern/`, Aufruf von `/admin` ohne Anmeldung, Dashboard, Modulschalter.
- **Ergebnis:** Anmeldung im Adminbereich funktioniert. Die Protokollanzeige zeigt Einträge. `/kern/` liefert 404. `/admin` ohne Anmeldung liefert 401 durch den Passwortschutz der Testseite; das ist erwartet, weil die Prüfung vor der Adminanmeldung greift. Der Modulschalter ist nicht sichtbar, weil noch kein Modul registriert ist; der Test mit einem Wegwerf-Modul ist offen (M2-05). Das Dashboard zeigt den Hinweis „Änderungen für Mannschaften können nicht geladen werden“. Ursache laut Prüfung: fehlendes Recht SELECT auf `vc_staging.kern_mannschaften_protokoll`.
- **Betroffene Dateien:** keine (reine Prüfung)

### 2026-12-24, Entscheidung Mannschaften-Protokoll: Vergabe freigegeben, Ausführung ausstehend
- **Ziel:** Fehlendes Recht auf `vc_staging.kern_mannschaften_protokoll` beheben, damit das Dashboard die Mannschaftsänderungen laden kann.
- **Schritte:** Freigabe durch den Projektinhaber am 24.12.2026. Vorgesehen ist die Vergabe von SELECT und INSERT auf `vc_staging.kern_mannschaften_protokoll` für `vc_admin@localhost`. Die Ausführung durch den Betreiber steht aus.
- **Ergebnis:** Freigabe erteilt, Ausführung ausstehend. Dieser Eintrag wird nach der Ausführung um Ergebnis und Prüfung per `SHOW GRANTS` ergänzt.
- **Betroffene Dateien:** keine in diesem Schritt; Datenbankrechte auf `vc_staging` nach Ausführung

### 2026-12-24, Nachtrag zu „Entscheidung Mannschaften-Protokoll“: Ausgeführt
- **Status:** Ausgeführt. Dieser Nachtrag ergänzt den Eintrag „Entscheidung Mannschaften-Protokoll“ oben; der Eintrag selbst bleibt unverändert.
- **Ziel:** Fehlendes Recht auf `vc_staging.kern_mannschaften_protokoll` beheben, damit das Dashboard die Mannschaftsänderungen laden kann.
- **Schritte:** Ausführung durch den Betreiber am 24.12.2026, nach Freigabe durch den Projektinhaber. Anmeldung:

  ```bash
  ssh markus@212.227.135.53
  sudo mysql
  ```

  Dann:

  ```sql
  GRANT SELECT, INSERT ON vc_staging.kern_mannschaften_protokoll
    TO 'vc_admin'@'localhost';
  FLUSH PRIVILEGES;
  ```

  Kontrolle per `SHOW GRANTS FOR 'vc_admin'@'localhost';`.
- **Ergebnis:** `SHOW GRANTS` zeigt die Zeile für `vc_staging.kern_mannschaften_protokoll` (SELECT, INSERT). Browser-Prüfung auf test.vereinscockpit.app/admin/index.php durch den Betreiber: Der Hinweis „Änderungen für Mannschaften können nicht geladen werden“ ist verschwunden, die Mannschaftseinträge sind sichtbar.
- **Betroffene Dateien:** Datenbankrechte auf `vc_staging` (Server); `docs/BETRIEB.md` (Repository, nur dieser Nachtrag)

### 2026-12-25, Live-Deploy und Datenbankrechte vc_app
- **Ziel:** Stand von staging nach Live übernehmen, die Datenbankrechte für `vc_app` nachziehen und die Live-Funktionen prüfen.
- **Schritte:** PR #120 (staging nach main) durch den Projektinhaber gemergt; der Workflow `deploy.yml` lief auf Live. Die Datei `deploy/rechte/2026-12-25_vc_app_live.sql` (PR #121, nach staging gemergt) wurde durch den Betreiber auf `vc_app` ausgeführt. Die Datei wird nicht von `deploy/migrate.sh` und nicht von einem Workflow ausgeführt. Aufgenommen nach Entscheidung des Projektinhabers vom 25.12.2026: DELETE auf `kern_mannschaften_personen`, SELECT und INSERT auf `kern_mannschaften_protokoll`, UPDATE auf `kern_admin_benutzer`. Prüfung per `SHOW GRANTS FOR 'vc_admin'@'localhost';` und `SHOW GRANTS FOR 'vc_web'@'localhost';`.
- **Ergebnis:** Deploy auf Live erfolgreich, Migrationen 0006 bis 0015 auf `vc_app` angewendet. Der Workflow enthält keinen Smoke-Test. Die Rechte für `vc_admin` und `vc_web` sind per `SHOW GRANTS` geprüft und vollständig. Funktionsprüfung Live durch den Projektinhaber: Personen, Mannschaften, Trainingszeiten, Modulschalter und Benutzerverwaltung funktionieren. Offen: M2-08 (Ausnahme `vc_anlegen` beenden), Betreiberschritte nach Live.
- **Betroffene Dateien:** `deploy/rechte/2026-12-25_vc_app_live.sql`, `db/migrations/0006` bis `0015` (Repository); Datenbankrechte und Migrationsstand auf `vc_app` (Server)
- **Asana:** 1221685814348286 (M2-08, offen)
