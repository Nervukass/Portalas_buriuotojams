<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/includes/report_helpers.php';
require_once __DIR__ . '/../app/includes/forecast_helpers.php';

requireLogin();

$user = getCurrentUser();
$regions = array();
$preferences = array();
$errors = array();
$pageError = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$profileSettings = null;
$profileRegionId = 0;
$profileForecastHours = 6;
$currentForecast = null;
$futureForecast = null;
$latestCollectedAt = null;
$profileErrors = array();
$forecastTargetTime = null;
$isExactCurrentForecast = false;
$formValues = array(
    'id' => 0,
    'region_id' => '',
    'min_wind_speed' => '',
    'max_wind_speed' => '',
    'wind_direction' => '',
    'is_active' => true,
);
$directions = array('N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW');

try {
    $database = getDatabaseConnection();
    $regionsStatement = $database->prepare('SELECT id, name FROM regions WHERE is_active = 1 ORDER BY name ASC');
    $regionsStatement->execute();
    $regions = $regionsStatement->fetchAll();

    $profileStatement = $database->prepare(
        'SELECT preferred_region_id, forecast_hours
         FROM user_profile_settings
         WHERE user_id = :user_id
         LIMIT 1'
    );
    $profileStatement->execute(array(':user_id' => $user['id']));
    $profileSettings = $profileStatement->fetch();
    if ($profileSettings !== false) {
        $profileRegionId = (int) $profileSettings['preferred_region_id'];
        $profileForecastHours = (int) $profileSettings['forecast_hours'];
    } elseif (count($regions) > 0) {
        $profileRegionId = (int) $regions[0]['id'];
    }

    if (isPostRequest() && isset($_POST['action']) && $_POST['action'] === 'profile_forecast_settings') {
        requireValidCsrfToken();
        $profileRegionId = isset($_POST['preferred_region_id']) ? (int) $_POST['preferred_region_id'] : 0;
        $profileForecastHours = isset($_POST['forecast_hours']) ? (int) $_POST['forecast_hours'] : 0;

        if ($profileRegionId < 1) {
            $profileErrors[] = 'Pasirinkite regioną.';
        } else {
            $regionCheckStatement = $database->prepare('SELECT id FROM regions WHERE id = :id AND is_active = 1 LIMIT 1');
            $regionCheckStatement->execute(array(':id' => $profileRegionId));
            if ($regionCheckStatement->fetch() === false) {
                $profileErrors[] = 'Pasirinktas regionas nerastas.';
            }
        }
        if ($profileForecastHours < 1 || $profileForecastHours > 168) {
            $profileErrors[] = 'Prognozės laikotarpis turi būti nuo 1 iki 168 valandų.';
        }

        if (count($profileErrors) === 0) {
            $saveProfileStatement = $database->prepare(
                'INSERT INTO user_profile_settings (user_id, preferred_region_id, forecast_hours)
                 VALUES (:user_id, :region_id, :forecast_hours)
                 ON DUPLICATE KEY UPDATE preferred_region_id = VALUES(preferred_region_id),
                                         forecast_hours = VALUES(forecast_hours)'
            );
            $saveProfileStatement->execute(array(
                ':user_id' => $user['id'],
                ':region_id' => $profileRegionId,
                ':forecast_hours' => $profileForecastHours,
            ));
            setFlashMessage('success', 'Vėjo prognozės nustatymai išsaugoti.');
            redirectTo('preferences.php');
        }
    }

    if ($profileRegionId > 0) {
        $nowTarget = portalNowUtc();
        $futureTarget = gmdate('Y-m-d H:i:s', strtotime($nowTarget . ' UTC') + ($profileForecastHours * 3600));
        $forecastTargetTime = $futureTarget;

        $latestCollectedStatement = $database->prepare(
            'SELECT MAX(collected_at) FROM weather_data WHERE region_id = :region_id'
        );
        $latestCollectedStatement->execute(array(':region_id' => $profileRegionId));
        $latestCollectedAt = $latestCollectedStatement->fetchColumn();

        $futureStatement = $database->prepare(
            'SELECT forecast_time, collected_at, wind_speed, wind_direction_deg, temperature, wind_gusts
             FROM weather_data
             WHERE region_id = :region_id
               AND forecast_time >= :now_utc
             ORDER BY forecast_time ASC'
        );
        $futureStatement->execute(array(':region_id' => $profileRegionId, ':now_utc' => $nowTarget));
        $futureForecastRecords = array();
        foreach ($futureStatement->fetchAll() as $forecast) {
            if (isValidForecastRecord($forecast)) {
                $futureForecastRecords[] = $forecast;
            }
        }

        list($currentForecast, $isExactCurrentForecast) = findExactOrNearestFutureForecast($futureForecastRecords, $nowTarget);
        $futureForecast = findForecastNearestTarget($futureForecastRecords, $futureTarget, $nowTarget);
    }

    if ($editId > 0 && (!isPostRequest() || (isset($_POST['action']) && $_POST['action'] !== 'profile_forecast_settings'))) {
        $editStatement = $database->prepare(
            'SELECT id, region_id, min_wind_speed, max_wind_speed, wind_direction, is_active
             FROM user_preferences
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $editStatement->execute(array(':id' => $editId, ':user_id' => $user['id']));
        $preference = $editStatement->fetch();

        if ($preference === false) {
            $pageError = 'Pasirinkti nustatymai nerasti.';
        } else {
            $formValues = $preference;
            $formValues['is_active'] = (bool) $preference['is_active'];
        }
    }

    if (isPostRequest() && (!isset($_POST['action']) || $_POST['action'] !== 'profile_forecast_settings')) {
        requireValidCsrfToken();
        $formValues = array(
            'id' => isset($_POST['preference_id']) ? (int) $_POST['preference_id'] : 0,
            'region_id' => isset($_POST['region_id']) ? (int) $_POST['region_id'] : 0,
            'min_wind_speed' => isset($_POST['min_wind_speed']) ? trim($_POST['min_wind_speed']) : '',
            'max_wind_speed' => isset($_POST['max_wind_speed']) ? trim($_POST['max_wind_speed']) : '',
            'wind_direction' => isset($_POST['wind_direction']) ? $_POST['wind_direction'] : '',
            'is_active' => isset($_POST['is_active']),
        );

        if ($formValues['region_id'] < 1) {
            $errors[] = 'Pasirinkite regioną.';
        }

        if (!is_numeric($formValues['min_wind_speed']) || (float) $formValues['min_wind_speed'] < 0 || (float) $formValues['min_wind_speed'] > 999.99) {
            $errors[] = 'Įveskite teisingą minimalų vėjo stiprumą.';
        }

        if ($formValues['max_wind_speed'] !== '') {
            if (!is_numeric($formValues['max_wind_speed']) || (float) $formValues['max_wind_speed'] < 0 || (float) $formValues['max_wind_speed'] > 999.99) {
                $errors[] = 'Įveskite teisingą maksimalų vėjo stiprumą.';
            } elseif (is_numeric($formValues['min_wind_speed']) && (float) $formValues['max_wind_speed'] < (float) $formValues['min_wind_speed']) {
                $errors[] = 'Maksimalus vėjo stiprumas negali būti mažesnis už minimalų.';
            }
        }

        if ($formValues['wind_direction'] !== '' && !in_array($formValues['wind_direction'], $directions, true)) {
            $errors[] = 'Pasirinkite leistiną vėjo kryptį.';
        }

        if (count($errors) === 0) {
            $regionCheckStatement = $database->prepare('SELECT id FROM regions WHERE id = :id LIMIT 1');
            $regionCheckStatement->execute(array(':id' => $formValues['region_id']));

            if ($regionCheckStatement->fetch() === false) {
                $errors[] = 'Pasirinktas regionas nerastas.';
            }
        }

        if (count($errors) === 0) {
            $parameters = array(
                ':region_id' => $formValues['region_id'],
                ':min_wind_speed' => $formValues['min_wind_speed'],
                ':max_wind_speed' => $formValues['max_wind_speed'] === '' ? null : $formValues['max_wind_speed'],
                ':wind_direction' => $formValues['wind_direction'] === '' ? null : $formValues['wind_direction'],
                ':is_active' => $formValues['is_active'] ? 1 : 0,
                ':user_id' => $user['id'],
            );

            if ($formValues['id'] > 0) {
                $parameters[':id'] = $formValues['id'];
                $saveStatement = $database->prepare(
                    'UPDATE user_preferences
                     SET region_id = :region_id, min_wind_speed = :min_wind_speed,
                         max_wind_speed = :max_wind_speed, wind_direction = :wind_direction,
                         is_active = :is_active
                     WHERE id = :id AND user_id = :user_id'
                );
                $saveStatement->execute($parameters);
                setFlashMessage('success', 'Vėjo nustatymai atnaujinti.');
            } else {
                $saveStatement = $database->prepare(
                    'INSERT INTO user_preferences (user_id, region_id, min_wind_speed, max_wind_speed, wind_direction, is_active)
                     VALUES (:user_id, :region_id, :min_wind_speed, :max_wind_speed, :wind_direction, :is_active)'
                );
                $saveStatement->execute($parameters);
                setFlashMessage('success', 'Vėjo nustatymai išsaugoti.');
            }

            redirectTo('preferences.php');
        }
    }

    $preferencesStatement = $database->prepare(
        'SELECT p.id, p.min_wind_speed, p.max_wind_speed, p.wind_direction, p.is_active, r.name AS region_name
         FROM user_preferences AS p
         INNER JOIN regions AS r ON r.id = p.region_id
         WHERE p.user_id = :user_id
         ORDER BY p.id DESC'
    );
    $preferencesStatement->execute(array(':user_id' => $user['id']));
    $preferences = $preferencesStatement->fetchAll();
} catch (Throwable $exception) {
    $pageError = 'Nustatymų nepavyko įkelti arba išsaugoti. Bandykite vėliau.';
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vėjo nustatymai | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('preferences'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Vartotojo aplinka</p>
            <h1>Vėjo nustatymai</h1>
            <p>Nurodykite norimas sąlygas pasirinktam regionui. Kai prognozė jas atitiks, sukurta žinutė atsiras jūsų profilio skiltyje „Žinutės“.</p>
        </section>

        <section class="content-card">
            <h2>Vėjo prognozės nustatymai</h2>
            <?php renderFlashMessages(); ?>
            <?php if (count($profileErrors) > 0): ?>
                <div class="notice notice-error" role="alert"><ul class="notice-list"><?php foreach ($profileErrors as $error): ?><li><?php echo escapeHtml($error); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="preferences.php">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                <input type="hidden" name="action" value="profile_forecast_settings">
                <div class="form-grid">
                    <div>
                        <label for="preferred_region_id">Regionas</label>
                        <select id="preferred_region_id" name="preferred_region_id" required>
                            <option value="">Pasirinkite regioną</option>
                            <?php foreach ($regions as $region): ?>
                                <option value="<?php echo (int) $region['id']; ?>"<?php echo (int) $profileRegionId === (int) $region['id'] ? ' selected' : ''; ?>><?php echo escapeHtml($region['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="forecast_hours">Prognozės laikotarpis (valandomis)</label>
                        <input id="forecast_hours" name="forecast_hours" type="number" min="1" max="168" required value="<?php echo (int) $profileForecastHours; ?>">
                        <div class="forecast-hour-presets" aria-label="Dažni laikotarpiai">
                            <?php foreach (array(1, 3, 6, 12, 24) as $hours): ?>
                                <button type="button" class="secondary-button" data-hours="<?php echo $hours; ?>"><?php echo $hours; ?> val.</button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <button class="primary-button" type="submit">Išsaugoti nustatymus</button>
            </form>

            <?php
            $selectedRegionName = null;
            foreach ($regions as $region) {
                if ((int) $region['id'] === (int) $profileRegionId) {
                    $selectedRegionName = $region['name'];
                    break;
                }
            }
            $isStale = false;
            if ($latestCollectedAt !== null) {
                $isStale = (time() - strtotime($latestCollectedAt . ' UTC')) > (6 * 3600);
            }
            ?>
            <div class="forecast-cards">
                <article class="forecast-card">
                    <p class="eyebrow"><?php echo $isExactCurrentForecast ? 'Vėjas dabar' : 'Artimiausia prognozė'; ?></p>
                    <h3><?php echo escapeHtml($selectedRegionName ?: 'Regionas nepasirinktas'); ?></h3>
                    <?php if ($currentForecast === null): ?>
                        <p class="notice notice-warning">Artimiausiu metu šiam regionui orų prognozių duomenų nėra. Bandykite vėliau arba pasirinkite kitą regioną.</p>
                    <?php else: ?>
                        <dl class="forecast-details">
                            <dt>Vėjo stiprumas</dt><dd><?php echo escapeHtml($currentForecast['wind_speed']); ?> kn</dd>
                            <dt>Vėjo kryptis</dt><dd><?php echo escapeHtml(windDirectionFromDegrees($currentForecast['wind_direction_deg']) ?: 'Nėra duomenų'); ?></dd>
                            <dt>Vėjo gūsiai</dt><dd><?php echo $currentForecast['wind_gusts'] === null ? 'Nėra duomenų' : escapeHtml($currentForecast['wind_gusts']) . ' kn'; ?></dd>
                            <dt>Temperatūra</dt><dd><?php echo $currentForecast['temperature'] === null ? 'Nėra duomenų' : escapeHtml($currentForecast['temperature']) . ' °C'; ?></dd>
                            <dt>Prognozės laikas</dt><dd><?php echo escapeHtml(formatUtcForVilnius($currentForecast['forecast_time'])); ?> (Vilniaus laiku)</dd>
                        </dl>
                    <?php endif; ?>
                </article>

                <article class="forecast-card">
                    <p class="eyebrow">Po pasirinkto laiko</p>
                    <h3>Vėjo prognozė po <?php echo (int) $profileForecastHours; ?> val.</h3>
                    <?php if ($futureForecast === null): ?>
                        <p class="notice notice-warning">Pasirinktam laikui orų prognozės duomenų nėra.</p>
                    <?php else: ?>
                        <dl class="forecast-details">
                            <dt>Vėjo stiprumas</dt><dd><?php echo escapeHtml($futureForecast['wind_speed']); ?> kn</dd>
                            <dt>Vėjo kryptis</dt><dd><?php echo escapeHtml(windDirectionFromDegrees($futureForecast['wind_direction_deg']) ?: 'Nėra duomenų'); ?></dd>
                            <dt>Vėjo gūsiai</dt><dd><?php echo $futureForecast['wind_gusts'] === null ? 'Nėra duomenų' : escapeHtml($futureForecast['wind_gusts']) . ' kn'; ?></dd>
                            <dt>Temperatūra</dt><dd><?php echo $futureForecast['temperature'] === null ? 'Nėra duomenų' : escapeHtml($futureForecast['temperature']) . ' °C'; ?></dd>
                            <dt>Tikrą prognozės laiką</dt><dd><?php echo escapeHtml(formatUtcForVilnius($futureForecast['forecast_time'])); ?> (Vilniaus laiku)</dd>
                        </dl>
                    <?php endif; ?>
                    <?php if ($futureForecast !== null): ?>
                        <p class="forecast-note">Artimiausias įrašas tiksliniam laikui <?php echo escapeHtml(formatUtcForVilnius($forecastTargetTime)); ?> (Vilniaus laiku).</p>
                    <?php endif; ?>
                </article>
            </div>
            <?php if ($latestCollectedAt !== null): ?>
                <p class="forecast-update<?php echo $isStale ? ' forecast-update-stale' : ''; ?>">
                    Duomenys paskutinį kartą atnaujinti: <?php echo escapeHtml(formatUtcForVilnius($latestCollectedAt)); ?> (Vilniaus laiku).
                    <?php if ($isStale): ?>Šie duomenys gali būti pasenę (senesni nei 6 valandos).<?php endif; ?>
                </p>
            <?php else: ?>
                <p class="forecast-update forecast-update-stale">Šiam regionui nėra orų duomenų atnaujinimo informacijos.</p>
            <?php endif; ?>
        </section>

        <section class="content-card form-card-wide">
            <h2><?php echo (int) $formValues['id'] > 0 ? 'Redaguoti nustatymus' : 'Nauji nustatymai'; ?></h2>
            <?php renderFlashMessages(); ?>
            <?php if ($pageError !== null): ?>
                <p class="notice notice-error" role="alert"><?php echo escapeHtml($pageError); ?></p>
            <?php endif; ?>
            <?php if (count($errors) > 0): ?>
                <div class="notice notice-error" role="alert"><ul class="notice-list"><?php foreach ($errors as $error): ?><li><?php echo escapeHtml($error); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="preferences.php">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                <input type="hidden" name="preference_id" value="<?php echo (int) $formValues['id']; ?>">

                <div class="form-grid">
                    <div>
                        <label for="region_id">Regionas</label>
                        <select id="region_id" name="region_id" required>
                            <option value="">Pasirinkite regioną</option>
                            <?php foreach ($regions as $region): ?>
                                <option value="<?php echo (int) $region['id']; ?>"<?php echo (int) $formValues['region_id'] === (int) $region['id'] ? ' selected' : ''; ?>><?php echo escapeHtml($region['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="min_wind_speed">Minimalus vėjo stiprumas</label>
                        <input id="min_wind_speed" name="min_wind_speed" type="number" min="0" max="999.99" step="0.01" required value="<?php echo escapeHtml($formValues['min_wind_speed']); ?>">
                    </div>
                    <div>
                        <label for="max_wind_speed">Maksimalus vėjo stiprumas</label>
                        <input id="max_wind_speed" name="max_wind_speed" type="number" min="0" max="999.99" step="0.01" value="<?php echo escapeHtml($formValues['max_wind_speed']); ?>">
                    </div>
                    <div>
                        <label for="wind_direction">Pageidaujama vėjo kryptis</label>
                        <select id="wind_direction" name="wind_direction">
                            <option value="">Nesvarbu</option>
                            <?php foreach ($directions as $direction): ?>
                                <option value="<?php echo $direction; ?>"<?php echo $formValues['wind_direction'] === $direction ? ' selected' : ''; ?>><?php echo $direction; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <label class="checkbox-label" for="is_active"><input id="is_active" name="is_active" type="checkbox" value="1"<?php echo $formValues['is_active'] ? ' checked' : ''; ?>> Naudoti šiuos nustatymus ataskaitose ir pranešimuose</label>
                <button class="primary-button" type="submit">Išsaugoti nustatymus</button>
                <?php if ((int) $formValues['id'] > 0): ?><a class="secondary-link" href="preferences.php">Atšaukti redagavimą</a><?php endif; ?>
            </form>
        </section>

        <section class="content-card" aria-labelledby="preference-list-title">
            <h2 id="preference-list-title">Mano išsaugoti nustatymai</h2>
            <?php if (count($preferences) === 0): ?>
                <p class="empty-state">Dar nėra išsaugotų vėjo nustatymų.</p>
            <?php else: ?>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Regionas</th><th>Vėjo intervalas</th><th>Kryptis</th><th>Būsena</th><th>Veiksmas</th></tr></thead>
                        <tbody>
                            <?php foreach ($preferences as $preference): ?>
                                <tr>
                                    <td><?php echo escapeHtml($preference['region_name']); ?></td>
                                    <td><?php echo escapeHtml($preference['min_wind_speed']); ?>–<?php echo $preference['max_wind_speed'] === null ? 'be ribos' : escapeHtml($preference['max_wind_speed']); ?></td>
                                    <td><?php echo $preference['wind_direction'] === null ? 'Nesvarbu' : escapeHtml($preference['wind_direction']); ?></td>
                                    <td><?php echo (int) $preference['is_active'] === 1 ? 'Aktyvūs' : 'Neaktyvūs'; ?></td>
                                    <td><a href="preferences.php?edit=<?php echo (int) $preference['id']; ?>">Redaguoti</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <script>
        document.querySelectorAll('[data-hours]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('forecast_hours').value = button.getAttribute('data-hours');
            });
        });
    </script>
    <?php renderSiteFooter(); ?>
</body>
</html>
