<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern. Logo-Upload fuer Vereinsangaben (Konzept Abschnitt 9, Entscheidung 15.12.2026, Weg A).
 * Die Datei liegt AUSSERHALB des Webroots im Ordner uploads/ neben dem Webroot. Ausgeliefert wird sie nur
 * ueber web/logo_anzeigen.php, das den Inhaltstyp selbst setzt. Dadurch ist keine Aenderung an der
 * Webserver-Konfiguration noetig und im Upload-Ordner wird nichts ausgefuehrt.
 * Schreibweg fuer den Pfad: kern_vereinsdaten_speichern() in vereinsdaten.php (Protokoll in derselben Transaktion).
 * Stand-Pruefung: $erwartet ist Pflicht und ist der logo_pfad, den der Benutzer beim Oeffnen gesehen hat (Konzept 5, Punkt 5).
 */

require_once __DIR__ . '/vereinsdaten.php';

const KERN_LOGO_MAX_BYTES = 2097152; // 2 MB
const KERN_LOGO_ERLAUBTE_ENDUNGEN = ['png', 'jpg', 'webp'];

/** Speicherort: Ordner uploads/ neben dem Webroot (auf dem Server: /var/www/vc-staging/uploads). */
function kern_logo_speicherordner(): string
{
    return dirname(__DIR__, 2) . '/uploads';
}

/** Prueft nur die Endung des Dateinamens (Gross- und Kleinschreibung egal). Die Endung entscheidet nicht ueber den Typ. */
function kern_logo_endung_erlaubt(string $dateiname): bool
{
    $endung = strtolower(pathinfo($dateiname, PATHINFO_EXTENSION));
    return in_array($endung, KERN_LOGO_ERLAUBTE_ENDUNGEN, true);
}

/**
 * Erkennt den Bildtyp am Inhalt. Gibt 'png', 'jpg', 'webp' oder null zurueck.
 * SVG und alle Nicht-Bilder liefern null.
 */
function kern_logo_erkennen(string $inhalt): ?string
{
    if ($inhalt === '') {
        return null;
    }
    $info = @getimagesizefromstring($inhalt);
    if ($info === false) {
        return null;
    }
    switch ($info[2] ?? null) {
        case IMAGETYPE_PNG:
            return 'png';
        case IMAGETYPE_JPEG:
            return 'jpg';
        case IMAGETYPE_WEBP:
            return 'webp';
        default:
            return null;
    }
}

/**
 * Reine Pruefung von Name, Groesse und Inhalt. Schreibt nichts.
 * Endung und erkannter Bildtyp muessen zusammenpassen (z. B. .jpg mit PNG-Inhalt wird abgelehnt).
 * Die Fehlermeldungen enthalten weder Dateinamen noch Pfade.
 * @return array{ok:bool,fehler:list<string>,endung:?string}
 */
function kern_logo_pruefen(string $dateiname, int $groesse, string $inhalt): array
{
    if ($groesse <= 0 || $inhalt === '') {
        return ['ok' => false, 'fehler' => ['Die Datei ist leer.'], 'endung' => null];
    }
    if ($groesse > KERN_LOGO_MAX_BYTES || strlen($inhalt) > KERN_LOGO_MAX_BYTES) {
        return ['ok' => false, 'fehler' => ['Die Datei ist größer als 2 MB.'], 'endung' => null];
    }
    if (!kern_logo_endung_erlaubt($dateiname)) {
        return ['ok' => false, 'fehler' => ['Erlaubt sind nur PNG, JPG und WebP.'], 'endung' => null];
    }
    $endung = kern_logo_erkennen($inhalt);
    if ($endung === null) {
        return ['ok' => false, 'fehler' => ['Die Datei ist kein gültiges PNG, JPG oder WebP.'], 'endung' => null];
    }
    $dateiendung = strtolower(pathinfo($dateiname, PATHINFO_EXTENSION));
    if ($dateiendung !== $endung) {
        return ['ok' => false, 'fehler' => ['Die Dateiendung passt nicht zum Bildinhalt.'], 'endung' => null];
    }
    return ['ok' => true, 'fehler' => [], 'endung' => $endung];
}

/**
 * Speichert die geprueften Bytes unter zufaelligem Namen und traegt den Pfad ueber die Kern-Schnittstelle ein.
 * Reihenfolge: neue Datei sichern, Datenbank und Protokoll in einer Transaktion, erst nach erfolgreichem
 * Commit die alte Datei loeschen. Schlaegt das Eintragen fehl (auch durch Stand-Abweichung), wird die neue Datei wieder entfernt.
 * Ein leerer $erwartet wird abgelehnt, bevor eine Datei geschrieben wird.
 * @param array $erwartet Stand beim Oeffnen, z. B. ['logo_pfad' => 'uploads/alt.png'] (Pflicht, nicht leer)
 * @return array{ok:bool,fehler:list<string>,pfad?:string}
 */
function kern_logo_speichern(string $inhalt, string $endung, string $benutzer, array $erwartet): array
{
    if ($erwartet === []) {
        return ['ok' => false, 'fehler' => ['Der Stand des Logos fehlt: Das Logo wurde nicht gespeichert. Bitte laden Sie die Seite neu.']];
    }
    $ordner = kern_logo_speicherordner();
    if (!is_dir($ordner) || !is_writable($ordner)) {
        error_log('VC Kern Logo: Speicherordner fehlt oder ist nicht beschreibbar.');
        return ['ok' => false, 'fehler' => ['Der Speicherort für das Logo ist nicht verfügbar.']];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $endung;
    $ziel = $ordner . '/' . $name;
    if (file_put_contents($ziel, $inhalt, LOCK_EX) === false) {
        error_log('VC Kern Logo: Schreiben der Datei fehlgeschlagen.');
        return ['ok' => false, 'fehler' => ['Das Logo konnte nicht gespeichert werden.']];
    }
    $neu = 'uploads/' . $name;
    $ergebnis = kern_vereinsdaten_speichern(['logo_pfad' => $neu], $benutzer, $erwartet);
    if ($ergebnis['ok'] !== true) {
        @unlink($ziel);
        return ['ok' => false, 'fehler' => $ergebnis['fehler']];
    }
    $alt = $ergebnis['alt']['logo_pfad'] ?? null;
    kern_logo_alte_datei_loeschen(is_string($alt) ? $alt : null, $neu);
    return ['ok' => true, 'fehler' => [], 'pfad' => $neu];
}

/**
 * Loescht die bisherige Logo-Datei nach erfolgreichem Ersetzen.
 * Nur wenn der alte Pfad gueltig ist und die Datei direkt im Upload-Ordner liegt (kern_logo_datei_pfad).
 * Der neue Pfad wird nie geloescht. Rueckgabe: true, wenn eine Datei geloescht wurde.
 */
function kern_logo_alte_datei_loeschen(?string $alt, string $neu): bool
{
    if ($alt === null || $alt === '' || $alt === $neu) {
        return false;
    }
    $pfad = kern_logo_datei_pfad($alt);
    if ($pfad === null) {
        error_log('VC Kern Logo: alte Datei nicht gelöscht (Pfad außerhalb des Upload-Ordners oder nicht vorhanden).');
        return false;
    }
    if (!@unlink($pfad)) {
        error_log('VC Kern Logo: alte Datei konnte nicht gelöscht werden.');
        return false;
    }
    return true;
}

/**
 * Vollstaendiger Upload-Ablauf fuer ein Element aus $_FILES.
 * Anmeldung und CSRF-Pruefung macht der Aufrufer (web/admin/logo.php).
 * @param array<string,mixed> $datei
 * @param array $erwartet Stand beim Oeffnen (Pflicht, siehe kern_logo_speichern)
 * @return array{ok:bool,fehler:list<string>,pfad?:string}
 */
function kern_logo_hochladen(array $datei, string $benutzer, array $erwartet): array
{
    $fehler = ['Die Datei konnte nicht hochgeladen werden.'];
    if (($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'fehler' => $fehler];
    }
    $tmp = (string) ($datei['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'fehler' => $fehler];
    }
    $inhalt = file_get_contents($tmp, false, null, 0, KERN_LOGO_MAX_BYTES + 1);
    if ($inhalt === false) {
        return ['ok' => false, 'fehler' => $fehler];
    }
    $pruefung = kern_logo_pruefen((string) ($datei['name'] ?? ''), (int) ($datei['size'] ?? 0), $inhalt);
    if ($pruefung['ok'] !== true) {
        return ['ok' => false, 'fehler' => $pruefung['fehler']];
    }
    return kern_logo_speichern($inhalt, (string) $pruefung['endung'], $benutzer, $erwartet);
}

/** Inhaltstyp zur Endung der gespeicherten Datei. */
function kern_logo_mime(string $endung): string
{
    return match ($endung) {
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'webp' => 'image/webp',
        default => 'application/octet-stream',
    };
}

/**
 * Gibt den absoluten Dateipfad zu einem gespeicherten logo_pfad zurueck, oder null.
 * Nur gueltige Pfade (Pruefregel in vereinsdaten.php), nur Dateien direkt im Upload-Ordner.
 */
function kern_logo_datei_pfad(string $relativ): ?string
{
    if (!kern_logo_pfad_gueltig($relativ)) {
        return null;
    }
    $basis = realpath(kern_logo_speicherordner());
    if ($basis === false) {
        return null;
    }
    $datei = realpath($basis . '/' . substr($relativ, strlen('uploads/')));
    if ($datei === false || !is_file($datei) || dirname($datei) !== $basis) {
        return null;
    }
    return $datei;
}
