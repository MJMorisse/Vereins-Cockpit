<?php
declare(strict_types=1);

/* TEST: Testseite fuer das Modul wegwerf (vor Promote entfernen). */
require_once __DIR__ . '/basis/vorlage.php';

vc_modul_seite_schuetzen('wegwerf');

$verein = vc_vereinsangaben();
echo vc_seite_html('wegwerf', 'Testmodul (Wegwerf)', $verein, '<p>Nur fuer den Modultest. Vor dem Promote entfernen.</p>');
