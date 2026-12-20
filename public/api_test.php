<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/services/WindguruApiClient.php';

requireAdmin();

function escapeApiHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatApiValue($value, $unit)
{
    if ($value === null || $value === '') {
        return 'Nėra duomenų';
    }

    if (is_numeric($value)) {
        return number_format((float) $value, 1, '.', '') . ($unit !== '' ? ' ' . $unit : '');
    }

    return (string) $value;
}

function isSafeExternalUrl($url)
{
    $parts = parse_url($url);

    return is_array($parts) && isset($parts['scheme']) && in_array($parts['scheme'], array('http', 'https'), true);
}

$regions = array();
$database = null;
$databaseError = null;
$apiError = null;
$apiResult = null;
$selectedRegionId = 0;

try {
    $database = getDatabaseConnection();
    $regionsStatement = $database->prepare(
        'SELECT id, name, latitude, longitude
         FROM regions
         ORDER BY name ASC'
    );
    $regionsStatement->execute();
    $regions = $regionsStatement->fetchAll();
} catch (Throwable $exception) {
    $databaseError = 'Nepavyko įkelti vietovių iš duomenų bazės. Patikrinkite MySQL prisijungimą.';
}

if (!isset($_SESSION['windguru_api_csrf']) || !is_string($_SESSION['windguru_api_csrf'])) {
    $_SESSION['windguru_api_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedRegionId = isset($_POST['region_id']) ? (int) $_POST['region_id'] : 0;
    $submittedToken = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    if (!is_string($submittedToken) || !hash_equals($_SESSION['windguru_api_csrf'], $submittedToken)) {
        $apiError = 'Neteisinga formos saugumo žyma. Perkraukite puslapį ir bandykite dar kartą.';
    } elseif ($database === null) {
        $apiError = 'API negalima tikrinti, kol nepasiekiama duomenų bazė.';
    } elseif ($selectedRegionId < 1) {
        $apiError = 'Pasirinkite vietovę.';
    } elseif (isset($_SESSION['windguru_api_last_request']) && time() - (int) $_SESSION['windguru_api_last_request'] < 3) {
        $apiError = 'Palaukite bent 3 sekundes prieš siųsdami kitą API užklausą.';
    } else {
        try {
            $regionStatement = $database->prepare(
                'SELECT id, name, latitude, longitude
                 FROM regions
                 WHERE id = :id
                 LIMIT 1'
            );
            $regionStatement->execute(array(':id' => $selectedRegionId));
            $selectedRegion = $regionStatement->fetch();

            if ($selectedRegion === false) {
                throw new RuntimeException('Pasirinkta vietovė nerasta.');
            }

            $secretsFile = __DIR__ . '/../app/config/secrets.local.php';

            if (!is_file($secretsFile)) {
                throw new RuntimeException('Nerastas vietinis Windguru API konfigūracijos failas.');
            }

            $secrets = require $secretsFile;

            if (!is_array($secrets) || !isset($secrets['windguru_api_key'])) {
                throw new RuntimeException('Windguru API raktas nenustatytas vietiniame konfigūracijos faile.');
            }

            $client = new WindguruApiClient($secrets['windguru_api_key']);
            $_SESSION['windguru_api_last_request'] = time();
            $apiResult = $client->getPointForecast($selectedRegion['latitude'], $selectedRegion['longitude']);
            $apiResult['region_name'] = $selectedRegion['name'];
        } catch (WindguruApiException $exception) {
            $apiError = $exception->getMessage();
        } catch (Throwable $exception) {
            $apiError = $exception->getMessage();
        }
    }
}

$formattedJson = null;
$attribution = array();

if ($apiResult !== null) {
    $formattedJson = json_encode(
        $apiResult['data'],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if (
        isset($apiResult['data']['meta']) &&
        is_array($apiResult['data']['meta']) &&
        isset($apiResult['data']['meta']['attribution']) &&
        is_array($apiResult['data']['meta']['attribution'])
    ) {
        $attribution = $apiResult['data']['meta']['attribution'];
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Windguru API testavimo puslapis.">
    <title>Windguru API testavimas | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('api'); ?>

    <main class="test-page">
        <section class="container test-intro" aria-labelledby="page-title">
            <p class="eyebrow">Windguru Developer API</p>
            <h1 id="page-title">API ryšio tikrinimas</h1>
            <p class="hero-text">Pasirinkite įkeltą buriavimo vietovę ir patikrinkite, ar testinis API atsakymas tinkamai gaunamas bei apdorojamas serveryje.</p>
        </section>

        <section class="container test-section" aria-labelledby="test-title">
            <h2 id="test-title">Testinė užklausa</h2>
            <p class="notice notice-warning"><strong>TESTINIAI DUOMENYS – tai nėra tikra orų prognozė.</strong> Jie naudojami tik API integracijai patikrinti ir nėra saugomi duomenų bazėje.</p>

            <?php if ($databaseError !== null): ?>
                <p class="notice notice-error" role="alert"><?php echo escapeApiHtml($databaseError); ?></p>
            <?php endif; ?>

            <?php if ($apiError !== null): ?>
                <p class="notice notice-error" role="alert"><?php echo escapeApiHtml($apiError); ?></p>
            <?php endif; ?>

            <form class="test-form" method="post" action="api_test.php">
                <input type="hidden" name="csrf_token" value="<?php echo escapeApiHtml($_SESSION['windguru_api_csrf']); ?>">
                <label for="region_id">Lietuvos buriavimo vietovė</label>
                <div class="form-row">
                    <select id="region_id" name="region_id" required<?php echo $databaseError !== null ? ' disabled' : ''; ?>>
                        <option value="">Pasirinkite vietovę</option>
                        <?php foreach ($regions as $region): ?>
                            <option value="<?php echo (int) $region['id']; ?>"<?php echo $selectedRegionId === (int) $region['id'] ? ' selected' : ''; ?>>
                                <?php echo escapeApiHtml($region['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="primary-button" type="submit"<?php echo $databaseError !== null || count($regions) === 0 ? ' disabled' : ''; ?>>Tikrinti API</button>
                </div>
                <p class="form-help">Užklausa vykdoma per PHP serveryje. API raktas niekada nėra siunčiamas į naršyklę.</p>
            </form>
        </section>

        <?php if ($apiResult !== null): ?>
            <section class="container test-section result-section" aria-labelledby="result-title">
                <p class="eyebrow">Gautas atsakymas</p>
                <h2 id="result-title"><?php echo escapeApiHtml($apiResult['region_name']); ?></h2>

                <?php if ($apiResult['sample'] !== null): ?>
                    <div class="result-grid">
                        <div class="result-item">
                            <span class="result-label">Modelis</span>
                            <strong><?php echo escapeApiHtml($apiResult['sample']['model'] !== null ? $apiResult['sample']['model'] : 'Nenurodytas'); ?></strong>
                        </div>
                        <div class="result-item">
                            <span class="result-label">Prognozės laikas</span>
                            <strong><?php echo escapeApiHtml($apiResult['sample']['forecast_time'] !== null ? $apiResult['sample']['forecast_time'] : 'Nenurodytas'); ?></strong>
                        </div>
                        <div class="result-item">
                            <span class="result-label">Vėjo stiprumas</span>
                            <strong><?php echo escapeApiHtml(formatApiValue($apiResult['sample']['wind_speed'], $apiResult['sample']['wind_unit'])); ?></strong>
                        </div>
                        <div class="result-item">
                            <span class="result-label">Vėjo kryptis</span>
                            <strong><?php echo escapeApiHtml(formatApiValue($apiResult['sample']['wind_direction'], '°')); ?></strong>
                        </div>
                        <div class="result-item">
                            <span class="result-label">Temperatūra</span>
                            <strong><?php echo escapeApiHtml(formatApiValue($apiResult['sample']['temperature'], $apiResult['sample']['temperature_unit'])); ?></strong>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="notice notice-warning">API atsakymas gautas, tačiau jame nėra pirmos prognozės duomenų eilutės.</p>
                <?php endif; ?>

                <?php if (count($attribution) > 0): ?>
                    <div class="attribution" aria-label="Duomenų šaltiniai">
                        <h3>Duomenų šaltiniai pagal Windguru API</h3>
                        <ul>
                            <?php foreach ($attribution as $source): ?>
                                <?php if (is_array($source) && isset($source['text'])): ?>
                                    <li>
                                        <?php if (isset($source['url']) && isSafeExternalUrl($source['url'])): ?>
                                            <a href="<?php echo escapeApiHtml($source['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo escapeApiHtml($source['text']); ?></a>
                                        <?php else: ?>
                                            <?php echo escapeApiHtml($source['text']); ?>
                                        <?php endif; ?>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <h3>API JSON atsakymas</h3>
                <pre class="api-json"><?php echo escapeApiHtml($formattedJson !== false ? $formattedJson : '{}'); ?></pre>
            </section>
        <?php endif; ?>
    </main>

    <?php renderSiteFooter(); ?>
</body>
</html>
