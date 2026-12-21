<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/includes/report_helpers.php';
require_once __DIR__ . '/../app/includes/forecast_helpers.php';

requireLogin();

$regions = array();
$forecasts = array();
$selectedRegionId = isset($_GET['region_id']) ? (int) $_GET['region_id'] : 0;
$selectedRegion = null;
$pageError = null;

try {
    $database = getDatabaseConnection();
    $regionsStatement = $database->prepare('SELECT id, name FROM regions ORDER BY name ASC');
    $regionsStatement->execute();
    $regions = $regionsStatement->fetchAll();

    if ($selectedRegionId > 0) {
        $regionStatement = $database->prepare('SELECT id, name FROM regions WHERE id = :id LIMIT 1');
        $regionStatement->execute(array(':id' => $selectedRegionId));
        $selectedRegion = $regionStatement->fetch();

        if ($selectedRegion === false) {
            $selectedRegion = null;
            $pageError = 'Pasirinkta vietovė nerasta.';
        } else {
            $forecastStatement = $database->prepare(
                'SELECT forecast_time, collected_at, wind_speed, wind_direction_deg, temperature, wind_gusts
                 FROM weather_data
                 WHERE region_id = :region_id
                   AND forecast_time >= :now_utc
                 ORDER BY forecast_time ASC
                 LIMIT 100'
            );
            $forecastStatement->execute(array(':region_id' => $selectedRegionId, ':now_utc' => portalNowUtc()));
            foreach ($forecastStatement->fetchAll() as $forecast) {
                if (isValidForecastRecord($forecast)) {
                    $forecasts[] = $forecast;
                }
            }
        }
    }
} catch (Throwable $exception) {
    $pageError = 'Nepavyko įkelti prognozių duomenų. Bandykite vėliau.';
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prognozės | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('forecast'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Vartotojo aplinka</p>
            <h1>Orų prognozės</h1>
            <p>Pasirinkite Lietuvos buriavimo vietovę ir peržiūrėkite tik duomenų bazėje esančius prognozių įrašus.</p>
        </section>

        <section class="content-card">
            <?php if ($pageError !== null): ?>
                <p class="notice notice-error" role="alert"><?php echo escapeHtml($pageError); ?></p>
            <?php endif; ?>
            <form class="filter-form" method="get" action="forecast.php">
                <label for="region_id">Regionas</label>
                <div class="form-row">
                    <select id="region_id" name="region_id" required>
                        <option value="">Pasirinkite regioną</option>
                        <?php foreach ($regions as $region): ?>
                            <option value="<?php echo (int) $region['id']; ?>"<?php echo $selectedRegionId === (int) $region['id'] ? ' selected' : ''; ?>><?php echo escapeHtml($region['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="primary-button" type="submit">Rodyti prognozes</button>
                </div>
            </form>
        </section>

        <?php if ($selectedRegion !== null): ?>
            <section class="content-card" aria-labelledby="forecast-title">
                <h2 id="forecast-title"><?php echo escapeHtml($selectedRegion['name']); ?></h2>
                <p class="source-note">Weather data by <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a>. Laikas rodomas Europe/Vilnius laiku.</p>
                <?php if (count($forecasts) === 0): ?>
                    <p class="notice notice-warning">Artimiausiu metu šiam regionui orų prognozių duomenų nėra. Bandykite vėliau arba pasirinkite kitą regioną.</p>
                <?php else: ?>
                    <?php
                    $forecastsStale = false;
                    foreach ($forecasts as $forecast) {
                        if (isForecastDataStale($forecast)) {
                            $forecastsStale = true;
                            break;
                        }
                    }
                    ?>
                    <?php if ($forecastsStale): ?>
                        <p class="notice notice-warning">Kai kurie rodomi duomenys gali būti pasenę (surinkimo laikas senesnis nei 6 valandos).</p>
                    <?php endif; ?>
                    <div class="table-scroll">
                        <table>
                            <thead><tr><th>Laikas</th><th>Vėjo stiprumas</th><th>Vėjo kryptis</th><th>Vėjo gūsiai</th><th>Temperatūra</th></tr></thead>
                            <tbody>
                                <?php foreach ($forecasts as $forecast): ?>
                                    <tr>
                                        <td><?php echo escapeHtml(formatUtcForVilnius($forecast['forecast_time'])); ?></td>
                                        <td><?php echo escapeHtml($forecast['wind_speed']); ?> kn</td>
                                        <td><?php echo $forecast['wind_direction_deg'] === null ? 'Nėra duomenų' : escapeHtml($forecast['wind_direction_deg']) . '°'; ?></td>
                                        <td><?php echo $forecast['wind_gusts'] === null ? 'Nėra duomenų' : escapeHtml($forecast['wind_gusts']) . ' kn'; ?></td>
                                        <td><?php echo $forecast['temperature'] === null ? 'Nėra duomenų' : escapeHtml($forecast['temperature']) . ' °C'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
