<?php
// PHP-Template-Baustein: Designwerte als CSS-Variablen im Seitenkopf.
//
// Erwartet $designWerte (array), z. B. aus DesignSpeicher::lade().
// Nur validierte Werte verwenden. CssVariablen::ausgeben() prüft und wirft bei Fehlern.

require_once __DIR__ . '/../CssVariablen.php';

$designWerte = $designWerte ?? [];
?>
<style id="vc-designwerte">
<?= CssVariablen::ausgeben($designWerte) ?>
</style>
