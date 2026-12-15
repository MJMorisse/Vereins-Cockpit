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

## Hinweis: Anführungszeichen in der Konfigurationsdatei

Der Konfig-Leser der Anmeldung entfernt ein umschließendes Paar einfacher oder doppelter Anführungszeichen. Ein Passwort, das am Anfang und am Ende dasselbe Anführungszeichen trägt, wird dadurch verändert. Bei der Einrichtung der Konfigurationsdatei daher auf Anführungszeichen am Rand des Passworts achten.
