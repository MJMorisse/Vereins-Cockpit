# Vereins-Cockpit (VC)

Modulare Homepage- und Verwaltungsplattform für Vereine.

## Ordnerstruktur

- `core/`: Login, Rollen, Sicherheit, Datenbankzugriff
- `base-modul/`: Startseite, Aktuelles, Kontakt, Impressum, Datenschutz
- `module/`: Zusatzmodule (z. B. Meetingorganisation), jeweils ein Unterordner
- `deploy/`: Deployment- und Provisioning-Skripte
- `docs/`: 90-Tage-Plan, AGB, AVV, Datenschutz, Löschkonzept

## Projektsteuerung

- Asana-Projekt: [VC] 90-Tage-Plan (Workspace Vereins-Cockpit)
- Technische Aufgaben: GitHub-Issues

## Regeln

- Keine Zugangsdaten im Repository. Geheimnisse liegen in Umgebungsvariablen auf dem Server.
- Produktive Änderungen nur nach Freigabe durch den Projektinhaber.
- Die TSG-Live-Website ist nicht Teil dieses Repositories.
