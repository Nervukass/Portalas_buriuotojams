<?php
// Vykdyti tik iš komandinės eilutės: php scripts/update_forecasts.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Šis scenarijus skirtas tik komandinei eilutei.\n"); }
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/services/ForecastUpdateService.php';

try {
    $service = new ForecastUpdateService(getDatabaseConnection());
    $result = $service->updateActiveRegions();
    echo 'Atnaujinta regionų: ' . $result['regions_updated'] . PHP_EOL;
    echo 'Įrašyta arba atnaujinta prognozių: ' . $result['forecasts_saved'] . PHP_EOL;
    foreach ($result['errors'] as $error) { fwrite(STDERR, 'Klaida: ' . $error . PHP_EOL); }
    exit(count($result['errors']) > 0 ? 1 : 0);
} catch (Throwable $exception) {
    fwrite(STDERR, "Prognozių atnaujinti nepavyko.\n");
    exit(1);
}
