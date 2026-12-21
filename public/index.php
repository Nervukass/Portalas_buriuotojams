<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/includes/forecast_helpers.php';

$regions = array();
$databaseAvailable = true;

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare(
        'SELECT r.id, r.name, r.latitude, r.longitude,
                wd.forecast_time, wd.collected_at, wd.wind_speed, wd.wind_direction_deg, wd.temperature, wd.wind_gusts
         FROM regions AS r
         LEFT JOIN weather_data AS wd ON wd.id = (
            SELECT latest.id FROM weather_data AS latest
            WHERE latest.region_id = r.id AND latest.forecast_time >= :now_utc
            ORDER BY latest.forecast_time ASC, latest.id ASC LIMIT 1
         )
         WHERE r.is_active = 1
         ORDER BY r.name ASC'
    );
    $statement->execute(array(':now_utc' => portalNowUtc()));

    foreach ($statement->fetchAll() as $region) {
        if ($region['forecast_time'] !== null && !isValidForecastRecord($region)) {
            $region['forecast_time'] = null;
            $region['wind_speed'] = null;
            $region['wind_direction_deg'] = null;
            $region['temperature'] = null;
            $region['wind_gusts'] = null;
        }
        $regions[] = array(
            'id' => (int) $region['id'],
            'name' => $region['name'],
            'latitude' => (float) $region['latitude'],
            'longitude' => (float) $region['longitude'],
            'forecastTimeUtc' => $region['forecast_time'] === null ? null : str_replace(' ', 'T', $region['forecast_time']) . 'Z',
            'windSpeed' => $region['wind_speed'] === null ? null : (float) $region['wind_speed'],
            'windDirectionDeg' => $region['wind_direction_deg'] === null ? null : (int) $region['wind_direction_deg'],
            'temperature' => $region['temperature'] === null ? null : (float) $region['temperature'],
            'windGusts' => $region['wind_gusts'] === null ? null : (float) $region['wind_gusts'],
            'dataStale' => $region['forecast_time'] !== null && isForecastDataStale($region),
        );
    }
} catch (Throwable $exception) {
    $databaseAvailable = false;
}

$regionsJson = json_encode(
    $regions,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);

if ($regionsJson === false) {
    $regionsJson = '[]';
}

if ($databaseAvailable) {
    $mapMessage = 'Aktyvių vietovių nėra.';
} else {
    $mapMessage = 'Žemėlapio duomenų nepavyko įkelti. Patikrinkite duomenų bazės prisijungimo nustatymus.';
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Lietuvos buriuotojų vėjo ir oro sąlygų portalas.">
    <title>Portalas buriuotojams</title>
    <link rel="preconnect" href="https://unpkg.com">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('map'); ?>

    <main>
        <div class="container flash-container"><?php renderFlashMessages(); ?></div>
        <section class="hero container" aria-labelledby="page-title">
            <p class="eyebrow">Lietuvos vandenys</p>
            <h1 id="page-title">Vėjo sąlygų žemėlapis buriuotojams</h1>
            <p class="hero-text">Vienoje vietoje stebėkite iš Open-Meteo gautas vėjo ir oro prognozes Lietuvos buriavimo vietovėse.</p>
            <div class="project-details" aria-label="Darbo informacija">
                <strong>IT projektas „Portalas buriuotojams“</strong>
                <span>Darbo autorius: Jokūbas Kilda</span>
                <span>2026 m.</span>
            </div>
        </section>

        <section class="container source-note">
            Weather data by <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a>
        </section>

        <section class="map-section container" aria-labelledby="map-title">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Interaktyvus žemėlapis</p>
                    <h2 id="map-title">Lietuvos vietovės</h2>
                </div>
                <p class="region-count">
                    Vietovių: <?php echo count($regions); ?>
                </p>
            </div>

            <?php if (!$databaseAvailable): ?>
                <p class="notice notice-error" role="alert">Nepavyko pasiekti duomenų bazės. Patikrinkite konfigūraciją ir ar MySQL serveris veikia.</p>
            <?php endif; ?>

            <div class="map-shell">
                <div id="zemelapis" aria-label="Lietuvos vietovių žemėlapis"></div>
                <p id="zemelapis-zinute" class="map-message" role="status"></p>
            </div>
        </section>

    </main>

    <?php renderSiteFooter(); ?>

    <script>
        window.portalRegions = <?php echo $regionsJson; ?>;
        window.portalMapMessage = <?php echo json_encode($mapMessage, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="assets/js/map.js"></script>
</body>
</html>
