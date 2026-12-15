<?php
declare(strict_types=1);

/*
 * Eigentuemer: Kern. Logo-Upload fuer Vereinsangaben (Konzept Abschnitt 9, Entscheidung 15.12.2026, Weg A).
 * Die Datei liegt AUSSERHALB des Webroots im Ordner uploads/ neben dem Webroot. Ausgeliefert wird sie nur
 * ueber web/logo_anzeigen.php, das den Inhaltstyp selbst setzt. Dadurch ist keine Aenderung an der
 * Webserver-Konfiguration noetig und im Upload-Ordner wird nichts ausgefuehrt.
 * Schreibweg fuer den Pfad: kern_vereinsdaten_speichern() in vereinsdaten.php (Protokoll in derselben Transaktion).
 */

require_once __DIR__ . '/vereinsdaten.php';

const KERN_LOGO_MAX_BYTES = 2097152; // 2 MB
const KERN_LOGO_ERLAUBTE_ENDUNGEN = ['png', 'jpg', 'jpeg', 'webp'];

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
    return ['ok' => true, 'fehler' => [], 'endung' => $endung];
}

/**
 * Speichert die geprueften Bytes unter zufaelligem Namen und traegt den Pfad ueber die Kern-Schnittstelle ein.
 * Schlaegt das Eintragen fehl, wird die neue Datei wieder entfernt.
 * @return array{ok:bool,fehler:list<string>}
 */
function kern_logo_speichern(string $inhalt, string $endung, string $benutzer): array
{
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
    $ergebnis = kern_vereinsdaten_speichern(['logo_pfad' => 'uploads/' . $name], $benutzer);
    if ($ergebnis['ok'] !== true) {
        @unlink($ziel);
    }
    return $ergebnis;
}

/**
 * Vollstaendiger Upload-Ablauf fuer ein Element aus $_FILES.
 * Anmeldung und CSRF-Pruefung macht der Aufrufer (web/admin/logo.php).
 * @param array<string,mixed> $datei
 * @return array{ok:bool,fehler:list<string>}
 */
function kern_logo_hochladen(array $datei, string $benutzer): array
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
    return kern_logo_speichern($inhalt, (string) $pruefung['endung'], $benutzer);
}

/** Inhaltstyp zur Endung der gespeicherten Datei. */
function kern_logo_mime(string $endung): string
{
    return match ($endung) {
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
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
