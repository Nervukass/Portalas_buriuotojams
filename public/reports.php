<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/includes/report_helpers.php';
require_once __DIR__ . '/../app/data/demo_report_data.php';

requireLogin();

$user = getCurrentUser();
$regions = array();
$selectedRegionId = isset($_GET['region_id']) ? (int) $_GET['region_id'] : 0;
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d', strtotime('+6 days'));
$demoMode = isset($_GET['demo_mode']) && $_GET['demo_mode'] === '1';
$selectedRegion = null;
$preference = null;
$report = null;
$pageError = null;
$pageMessage = null;

function isValidReportDate($date)
{
    $dateObject = DateTime::createFromFormat('Y-m-d', $date);

    return $dateObject !== false && $dateObject->format('Y-m-d') === $date;
}

function reportDateToUtc($date, $endOfDay)
{
    $time = new DateTime($date . ($endOfDay ? ' 23:59:59' : ' 00:00:00'), new DateTimeZone('Europe/Vilnius'));
    $time->setTimezone(new DateTimeZone('UTC'));
    return $time->format('Y-m-d H:i:s');
}

try {
    $database = getDatabaseConnection();
    $regionsStatement = $database->prepare('SELECT id, name FROM regions ORDER BY name ASC');
    $regionsStatement->execute();
    $regions = $regionsStatement->fetchAll();

    if ($selectedRegionId > 0) {
        if (!isValidReportDate($startDate) || !isValidReportDate($endDate) || $startDate > $endDate) {
            $pageError = 'Pasirinkite teisingą laikotarpio pradžią ir pabaigą.';
        } else {
            $regionStatement = $database->prepare('SELECT id, name FROM regions WHERE id = :id LIMIT 1');
            $regionStatement->execute(array(':id' => $selectedRegionId));
            $selectedRegion = $regionStatement->fetch();

            if ($selectedRegion === false) {
                $selectedRegion = null;
                $pageError = 'Pasirinktas regionas nerastas.';
            } else {
                $preferenceStatement = $database->prepare(
                    'SELECT min_wind_speed, max_wind_speed, wind_direction
                     FROM user_preferences
                     WHERE user_id = :user_id AND region_id = :region_id AND is_active = 1
                     ORDER BY id DESC
                     LIMIT 1'
                );
                $preferenceStatement->execute(array(':user_id' => $user['id'], ':region_id' => $selectedRegionId));
                $preference = $preferenceStatement->fetch();

                if ($preference === false) {
                    $preference = null;
                    $pageMessage = 'Šiam regionui neturite aktyvių vėjo nustatymų. Puslapyje „Nustatymai“ pasirinkite tą patį regioną ir pažymėkite „Naudoti šiuos nustatymus ataskaitose ir pranešimuose“. ';
                } else {
                    if ($demoMode) {
                        $records = getDemoReportData($selectedRegion['name'], $startDate);
                        $pageMessage = 'Rodomi demonstraciniai pavyzdiniai duomenys. Jie nėra tikra prognozė ir nėra saugomi duomenų bazėje.';
                    } else {
                        $forecastStatement = $database->prepare(
                            'SELECT forecast_time, wind_speed, wind_direction_deg, temperature, wind_gusts
                             FROM weather_data
                             WHERE region_id = :region_id
                               AND forecast_time >= :now_utc
                               AND forecast_time >= :start_time
                               AND forecast_time <= :end_time
                             ORDER BY forecast_time ASC'
                        );
                        $forecastStatement->execute(array(
                            ':region_id' => $selectedRegionId,
                            ':now_utc' => gmdate('Y-m-d H:i:s'),
                            ':start_time' => reportDateToUtc($startDate, false),
                            ':end_time' => reportDateToUtc($endDate, true),
                        ));
                        $records = $forecastStatement->fetchAll();
                    }

                    if (count($records) < 2) {
                        $pageMessage = $demoMode
                            ? 'Demonstracinei ataskaitai nepakanka įrašų.'
                            : 'Sukauptų Open-Meteo prognozių nepakanka ataskaitai. Paprašykite administratoriaus atnaujinti prognozes arba pasirinkite demonstracinį režimą.';
                    } else {
                        $report = buildReportRows($records, $preference);
                    }
                }
            }
        }
    }
} catch (Throwable $exception) {
    $pageError = 'Ataskaitos šiuo metu nepavyko sugeneruoti. Bandykite vėliau.';
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ataskaitos | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('reports'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Vartotojo aplinka</p>
            <h1>Ataskaitos</h1>
            <p>Ataskaita lygina sukauptus duomenis su Jūsų aktyviais vėjo nustatymais.</p>
        </section>

        <section class="content-card">
            <form class="filter-form" method="get" action="reports.php">
                <div class="form-grid">
                    <div>
                        <label for="region_id">Regionas</label>
                        <select id="region_id" name="region_id" required>
                            <option value="">Pasirinkite regioną</option>
                            <?php foreach ($regions as $region): ?>
                                <option value="<?php echo (int) $region['id']; ?>"<?php echo $selectedRegionId === (int) $region['id'] ? ' selected' : ''; ?>><?php echo escapeHtml($region['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="start_date">Laikotarpio pradžia</label>
                        <input id="start_date" name="start_date" type="date" required value="<?php echo escapeHtml($startDate); ?>">
                    </div>
                    <div>
                        <label for="end_date">Laikotarpio pabaiga</label>
                        <input id="end_date" name="end_date" type="date" required value="<?php echo escapeHtml($endDate); ?>">
                    </div>
                </div>
                <label class="checkbox-label" for="demo_mode"><input id="demo_mode" name="demo_mode" type="checkbox" value="1"<?php echo $demoMode ? ' checked' : ''; ?>> Naudoti aiškiai pažymėtus demonstracinius duomenis</label>
                <button class="primary-button" type="submit">Generuoti ataskaitą</button>
            </form>
        </section>

        <?php if ($pageError !== null): ?>
            <p class="notice notice-error" role="alert"><?php echo escapeHtml($pageError); ?></p>
        <?php endif; ?>

        <?php if ($pageMessage !== null): ?>
            <p class="notice notice-warning" role="status"><?php echo escapeHtml($pageMessage); ?></p>
        <?php endif; ?>

        <?php if ($report !== null && $selectedRegion !== null && $preference !== null): ?>
            <section class="content-card" aria-labelledby="report-title">
                <?php if ($demoMode): ?><p class="demo-label">DEMONSTRACINIAI DUOMENYS – ne tikra prognozė</p><?php endif; ?>
                <?php if (!$demoMode): ?><p class="source-note">Tikros prognozės išsaugotos iš <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a>. Laikas rodomas Europe/Vilnius laiku.</p><?php endif; ?>
                <h2 id="report-title"><?php echo escapeHtml($selectedRegion['name']); ?></h2>
                <p class="report-settings">Pasirinktas laikotarpis: <?php echo escapeHtml($startDate); ?> – <?php echo escapeHtml($endDate); ?>.</p>
                <p class="report-settings">Vėjo nustatymai: <?php echo escapeHtml($preference['min_wind_speed']); ?>–<?php echo $preference['max_wind_speed'] === null ? 'be maksimalios ribos' : escapeHtml($preference['max_wind_speed']); ?>; kryptis: <?php echo $preference['wind_direction'] === null ? 'nesvarbu' : escapeHtml($preference['wind_direction']); ?>.</p>

                <div class="summary-grid">
                    <div class="summary-item"><span>Visus kriterijus atitinkanti trukmė</span><strong><?php echo number_format($report['matching_hours'], 1, '.', ''); ?> val.</strong></div>
                    <div class="summary-item"><span>Norimo vėjo stiprumo trukmė</span><strong><?php echo number_format($report['wind_hours'], 1, '.', ''); ?> val.</strong></div>
                    <div class="summary-item"><span>Norimos krypties trukmė</span><strong><?php echo number_format($report['direction_hours'], 1, '.', ''); ?> val.</strong></div>
                    <div class="summary-item"><span>Vidutinė temperatūra</span><strong><?php echo $report['temperature_avg'] === null ? 'Nėra duomenų' : number_format($report['temperature_avg'], 1, '.', '') . ' °C'; ?></strong></div>
                    <div class="summary-item"><span>Temperatūros intervalas</span><strong><?php echo $report['temperature_min'] === null ? 'Nėra duomenų' : number_format($report['temperature_min'], 1, '.', '') . '–' . number_format($report['temperature_max'], 1, '.', '') . ' °C'; ?></strong></div>
                </div>

                <h3>Duomenų lentelė</h3>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Laikas</th><th>Vėjas</th><th>Kryptis</th><th>Gūsiai</th><th>Temperatūra</th><th>Intervalas</th><th>Atitinka</th></tr></thead>
                        <tbody>
                            <?php foreach ($report['rows'] as $row): ?>
                                <tr>
                                    <td><?php echo escapeHtml($demoMode ? $row['forecast_time'] : formatUtcForVilnius($row['forecast_time'])); ?></td>
                                    <td><?php echo escapeHtml($row['wind_speed']); ?> kn</td>
                                    <td><?php echo $row['direction_label'] === null ? 'Nėra duomenų' : escapeHtml($row['direction_label']) . ' (' . escapeHtml($row['wind_direction_deg']) . '°)'; ?></td>
                                    <td><?php echo !isset($row['wind_gusts']) || $row['wind_gusts'] === null ? 'Nėra duomenų' : escapeHtml($row['wind_gusts']) . ' kn'; ?></td>
                                    <td><?php echo $row['temperature'] === null ? 'Nėra duomenų' : escapeHtml($row['temperature']) . ' °C'; ?></td>
                                    <td><?php echo number_format($row['duration_hours'], 1, '.', ''); ?> val.</td>
                                    <td><?php echo $row['wind_matches'] && $row['direction_matches'] ? 'Taip' : 'Ne'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h3>Vėjo stiprumo grafikas</h3>
                <div class="bar-chart" role="img" aria-label="Vėjo stiprumo grafikas">
                    <?php foreach ($report['rows'] as $row): ?>
                        <?php $width = min(100, max(4, ((float) $row['wind_speed'] / 25) * 100)); ?>
                        <div class="bar-chart-row">
                            <span><?php echo escapeHtml(substr($row['forecast_time'], 11, 5)); ?></span>
                            <div class="bar-track"><div class="bar-value<?php echo $row['wind_matches'] ? ' bar-value-match' : ''; ?>" style="width: <?php echo number_format($width, 2, '.', ''); ?>%"></div></div>
                            <strong><?php echo escapeHtml($row['wind_speed']); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
