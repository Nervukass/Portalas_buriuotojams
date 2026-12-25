<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/includes/report_helpers.php';

requireLogin();
requireOrganizer();

$user = getCurrentUser();
$database = getDatabaseConnection();
$errors = array();
$directions = array('N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW');
$directionDegrees = array('N' => 0, 'NE' => 45, 'E' => 90, 'SE' => 135, 'S' => 180, 'SW' => 225, 'W' => 270, 'NW' => 315);
$form = array(
    'name' => '',
    'region_id' => '',
    'starts_at' => '',
    'ends_at' => '',
    'min_wind_speed' => '',
    'max_wind_speed' => '',
    'preferred_wind_direction' => '',
);

function vilniusToUtc($value)
{
    $date = DateTime::createFromFormat('Y-m-d\TH:i', $value, new DateTimeZone('Europe/Vilnius'));
    if ($date === false) {
        throw new InvalidArgumentException('Neteisingas laikas.');
    }
    $date->setTimezone(new DateTimeZone('UTC'));
    return $date->format('Y-m-d H:i:s');
}

function utcToVilniusInput($value)
{
    $date = new DateTime($value, new DateTimeZone('UTC'));
    $date->setTimezone(new DateTimeZone('Europe/Vilnius'));
    return $date->format('Y-m-d\TH:i');
}

function directionName($degrees)
{
    if ($degrees === null || !is_numeric($degrees)) {
        return null;
    }
    $directions = array('N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW');
    return $directions[(int) floor((((float) $degrees + 22.5) % 360) / 45)];
}

$regionsStatement = $database->prepare('SELECT id, name FROM regions WHERE is_active = 1 ORDER BY name ASC');
$regionsStatement->execute();
$regions = $regionsStatement->fetchAll();

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
if ($editId > 0) {
    $editStatement = $database->prepare(
        'SELECT * FROM regattas WHERE id = :id AND organizer_id = :organizer_id LIMIT 1'
    );
    $editStatement->execute(array(':id' => $editId, ':organizer_id' => $user['id']));
    $editing = $editStatement->fetch();
    if ($editing !== false) {
        $form = array(
            'name' => $editing['name'],
            'region_id' => $editing['region_id'],
            'starts_at' => utcToVilniusInput($editing['starts_at']),
            'ends_at' => utcToVilniusInput($editing['ends_at']),
            'min_wind_speed' => $editing['min_wind_speed'],
            'max_wind_speed' => $editing['max_wind_speed'],
            'preferred_wind_direction' => $editing['preferred_wind_direction'],
        );
    } else {
        $errors[] = 'Regata nerasta arba ji priklauso kitam organizatoriui.';
        $editId = 0;
    }
}

if (isPostRequest()) {
    requireValidCsrfToken();
    $action = isset($_POST['action']) ? $_POST['action'] : 'save';

    if ($action === 'delete') {
        $deleteId = (int) (isset($_POST['regatta_id']) ? $_POST['regatta_id'] : 0);
        $deleteStatement = $database->prepare(
            'DELETE FROM regattas WHERE id = :id AND organizer_id = :organizer_id'
        );
        $deleteStatement->execute(array(':id' => $deleteId, ':organizer_id' => $user['id']));
        setFlashMessage($deleteStatement->rowCount() > 0 ? 'success' : 'error',
            $deleteStatement->rowCount() > 0 ? 'Regata ištrinta.' : 'Regatos ištrinti nepavyko.');
        redirectTo('regattas.php');
    }

    $form = array(
        'name' => isset($_POST['name']) ? trim($_POST['name']) : '',
        'region_id' => isset($_POST['region_id']) ? (int) $_POST['region_id'] : 0,
        'starts_at' => isset($_POST['starts_at']) ? trim($_POST['starts_at']) : '',
        'ends_at' => isset($_POST['ends_at']) ? trim($_POST['ends_at']) : '',
        'min_wind_speed' => isset($_POST['min_wind_speed']) ? trim($_POST['min_wind_speed']) : '',
        'max_wind_speed' => isset($_POST['max_wind_speed']) ? trim($_POST['max_wind_speed']) : '',
        'preferred_wind_direction' => isset($_POST['preferred_wind_direction']) ? $_POST['preferred_wind_direction'] : '',
    );

    if ($form['name'] === '' || strlen($form['name']) > 150) {
        $errors[] = 'Įveskite regatos pavadinimą (iki 150 simbolių).';
    }
    if ($form['region_id'] < 1) {
        $errors[] = 'Pasirinkite regioną.';
    }
    if (!is_numeric($form['min_wind_speed']) || (float) $form['min_wind_speed'] < 0) {
        $errors[] = 'Nurodykite teisingą minimalų vėjo stiprumą.';
    }
    if (!is_numeric($form['max_wind_speed']) || (float) $form['max_wind_speed'] < (float) $form['min_wind_speed']) {
        $errors[] = 'Maksimalus vėjo stiprumas turi būti ne mažesnis už minimalų.';
    }
    if ($form['preferred_wind_direction'] !== '' && !in_array($form['preferred_wind_direction'], $directions, true)) {
        $errors[] = 'Pasirinkite teisingą vėjo kryptį.';
    }

    try {
        $startsAt = vilniusToUtc($form['starts_at']);
        $endsAt = vilniusToUtc($form['ends_at']);
        if (strtotime($endsAt) <= strtotime($startsAt)) {
            $errors[] = 'Pabaigos laikas turi būti vėlesnis už pradžios laiką.';
        }
    } catch (Exception $exception) {
        $errors[] = 'Nurodykite teisingą pradžios ir pabaigos laiką.';
        $startsAt = null;
        $endsAt = null;
    }

    $regionCheck = $database->prepare('SELECT id FROM regions WHERE id = :id AND is_active = 1 LIMIT 1');
    $regionCheck->execute(array(':id' => $form['region_id']));
    if ($regionCheck->fetch() === false) {
        $errors[] = 'Pasirinktas regionas nerastas.';
    }

    if (count($errors) === 0) {
        $saveId = (int) (isset($_POST['regatta_id']) ? $_POST['regatta_id'] : 0);
        $params = array(
            ':organizer_id' => $user['id'],
            ':region_id' => $form['region_id'],
            ':name' => $form['name'],
            ':starts_at' => $startsAt,
            ':ends_at' => $endsAt,
            ':min_wind_speed' => (float) $form['min_wind_speed'],
            ':max_wind_speed' => (float) $form['max_wind_speed'],
            ':preferred_wind_direction' => $form['preferred_wind_direction'] === '' ? null : $form['preferred_wind_direction'],
        );
        if ($saveId > 0) {
            $params[':id'] = $saveId;
            $save = $database->prepare(
                'UPDATE regattas SET region_id = :region_id, name = :name, starts_at = :starts_at,
                 ends_at = :ends_at, min_wind_speed = :min_wind_speed, max_wind_speed = :max_wind_speed,
                 preferred_wind_direction = :preferred_wind_direction
                 WHERE id = :id AND organizer_id = :organizer_id'
            );
            $save->execute($params);
            $message = $save->rowCount() > 0 ? 'Regata atnaujinta.' : 'Regatos atnaujinti nepavyko arba ji priklauso kitam organizatoriui.';
        } else {
            $save = $database->prepare(
                'INSERT INTO regattas (organizer_id, region_id, name, starts_at, ends_at, min_wind_speed, max_wind_speed, preferred_wind_direction)
                 VALUES (:organizer_id, :region_id, :name, :starts_at, :ends_at, :min_wind_speed, :max_wind_speed, :preferred_wind_direction)'
            );
            $save->execute($params);
            $message = 'Regata sukurta.';
        }
        setFlashMessage(strpos($message, 'nepavyko') === false ? 'success' : 'error', $message);
        redirectTo('regattas.php');
    }
}

$lakeAreaColumn = $database->query("SHOW COLUMNS FROM regions LIKE 'lake_area'")->fetch();
$lakeAreaSelect = $lakeAreaColumn === false ? '0 AS lake_area' : 'r.lake_area';

$listStatement = $database->prepare(
    'SELECT rg.*, r.name AS region_name, ' . $lakeAreaSelect . '
     FROM regattas rg JOIN regions r ON r.id = rg.region_id
     WHERE rg.organizer_id = :organizer_id ORDER BY rg.starts_at DESC'
);
$listStatement->execute(array(':organizer_id' => $user['id']));
$regattas = $listStatement->fetchAll();

$report = null;
$reportId = isset($_GET['report']) ? (int) $_GET['report'] : 0;
if ($reportId > 0) {
    $reportStatement = $database->prepare(
        'SELECT rg.*, r.name AS region_name FROM regattas rg JOIN regions r ON r.id = rg.region_id
         WHERE rg.id = :id AND rg.organizer_id = :organizer_id LIMIT 1'
    );
    $reportStatement->execute(array(':id' => $reportId, ':organizer_id' => $user['id']));
    $selectedRegatta = $reportStatement->fetch();
    if ($selectedRegatta === false) {
        $errors[] = 'Ataskaitos regata nerasta arba ji priklauso kitam organizatoriui.';
    } else {
        $forecastStatement = $database->prepare(
            'SELECT forecast_time, wind_speed, wind_direction_deg, temperature
             FROM weather_data WHERE region_id = :region_id
             AND forecast_time >= :now_utc
             AND forecast_time >= :starts_at AND forecast_time <= :ends_at
             ORDER BY forecast_time ASC'
        );
        $forecastStatement->execute(array(
            ':region_id' => $selectedRegatta['region_id'],
            ':now_utc' => gmdate('Y-m-d H:i:s'),
            ':starts_at' => $selectedRegatta['starts_at'],
            ':ends_at' => $selectedRegatta['ends_at'],
        ));
        $reportRows = array();
        $forecastRecords = $forecastStatement->fetchAll();
        foreach ($forecastRecords as $forecastIndex => $forecast) {
            $intervalEnd = null;
            if (isset($forecastRecords[$forecastIndex + 1])) {
                $intervalEnd = $forecastRecords[$forecastIndex + 1]['forecast_time'];
            } else {
                $forecastDate = new DateTime($forecast['forecast_time'], new DateTimeZone('UTC'));
                $forecastDate->modify('+1 hour');
                $intervalEnd = $forecastDate->format('Y-m-d H:i:s');
            }
            $windMatches = (float) $forecast['wind_speed'] >= (float) $selectedRegatta['min_wind_speed']
                && (float) $forecast['wind_speed'] <= (float) $selectedRegatta['max_wind_speed'];
            $directionMatches = true;
            if ($selectedRegatta['preferred_wind_direction'] !== null && $forecast['wind_direction_deg'] !== null) {
                $expected = $directionDegrees[$selectedRegatta['preferred_wind_direction']];
                $actual = (float) $forecast['wind_direction_deg'];
                $difference = abs($actual - $expected);
                $difference = min($difference, 360 - $difference);
                $directionMatches = $difference <= 45;
            } elseif ($selectedRegatta['preferred_wind_direction'] !== null) {
                $directionMatches = false;
            }
            $forecast['direction_name'] = directionName($forecast['wind_direction_deg']);
            $forecast['wind_matches'] = $windMatches;
            $forecast['direction_matches'] = $directionMatches;
            $forecast['suitable'] = $windMatches && $directionMatches;
            $forecast['interval_end'] = $intervalEnd;
            $reportRows[] = $forecast;
        }
        $report = array('regatta' => $selectedRegatta, 'rows' => $reportRows);
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Regatos | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('regattas'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Regatų organizatorius</p>
            <h1>Regatų kūrimas ir valdymas</h1>
            <p>Kurkite regatas, redaguokite tik savo įrašus ir generuokite jų oro sąlygų tinkamumo ataskaitas.</p>
        </section>
        <div class="flash-container"><?php renderFlashMessages(); ?></div>
        <?php if (count($errors) > 0): ?>
            <div class="notice notice-error" role="alert"><ul class="notice-list"><?php foreach ($errors as $error): ?><li><?php echo escapeHtml($error); ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <section class="content-card">
            <h2><?php echo $editId > 0 ? 'Redaguoti regatą' : 'Nauja regata'; ?></h2>
            <form method="post" action="regattas.php<?php echo $editId > 0 ? '?edit=' . $editId : ''; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                <input type="hidden" name="action" value="save">
                <?php if ($editId > 0): ?><input type="hidden" name="regatta_id" value="<?php echo $editId; ?>"><?php endif; ?>
                <label for="name">Pavadinimas</label>
                <input id="name" name="name" maxlength="150" required value="<?php echo escapeHtml($form['name']); ?>">
                <label for="region_id">Regionas</label>
                <select id="region_id" name="region_id" required>
                    <option value="">Pasirinkite regioną</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?php echo (int) $region['id']; ?>"<?php echo (int) $form['region_id'] === (int) $region['id'] ? ' selected' : ''; ?>><?php echo escapeHtml($region['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="starts_at">Pradžios laikas (Vilniaus laiku)</label>
                <input id="starts_at" name="starts_at" type="datetime-local" required value="<?php echo escapeHtml($form['starts_at']); ?>">
                <label for="ends_at">Pabaigos laikas (Vilniaus laiku)</label>
                <input id="ends_at" name="ends_at" type="datetime-local" required value="<?php echo escapeHtml($form['ends_at']); ?>">
                <label for="min_wind_speed">Minimalus vėjo stiprumas (kn)</label>
                <input id="min_wind_speed" name="min_wind_speed" type="number" min="0" step="0.1" required value="<?php echo escapeHtml($form['min_wind_speed']); ?>">
                <label for="max_wind_speed">Maksimalus vėjo stiprumas (kn)</label>
                <input id="max_wind_speed" name="max_wind_speed" type="number" min="0" step="0.1" required value="<?php echo escapeHtml($form['max_wind_speed']); ?>">
                <label for="preferred_wind_direction">Pageidaujama vėjo kryptis</label>
                <select id="preferred_wind_direction" name="preferred_wind_direction">
                    <option value="">Bet kuri kryptis</option>
                    <?php foreach ($directions as $direction): ?>
                        <option value="<?php echo $direction; ?>"<?php echo $form['preferred_wind_direction'] === $direction ? ' selected' : ''; ?>><?php echo $direction; ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="primary-button" type="submit"><?php echo $editId > 0 ? 'Išsaugoti pakeitimus' : 'Sukurti regatą'; ?></button>
                <?php if ($editId > 0): ?><a class="secondary-link" href="regattas.php">Atšaukti redagavimą</a><?php endif; ?>
            </form>
        </section>

        <section class="content-card">
            <h2>Mano regatos</h2>
            <?php if (count($regattas) === 0): ?>
                <p class="notice notice-warning">Dar nesukūrėte regatų.</p>
            <?php else: ?>
                <div class="table-scroll"><table>
                    <thead><tr><th>Pavadinimas</th><th>Regionas</th><th>Ežero plotas</th><th>Laikas</th><th>Vėjo kriterijai</th><th>Veiksmai</th></tr></thead>
                    <tbody>
                    <?php foreach ($regattas as $regatta): ?>
                        <tr>
                            <td><?php echo escapeHtml($regatta['name']); ?></td>
                            <td><?php echo escapeHtml($regatta['region_name']); ?></td>
                            <td><?php echo escapeHtml(number_format((float) $regatta['lake_area'], 2, '.', '')); ?> ha</td>
                            <td><?php echo escapeHtml(formatUtcForVilnius($regatta['starts_at'])) . ' – ' . escapeHtml(formatUtcForVilnius($regatta['ends_at'])); ?></td>
                            <td><?php echo escapeHtml($regatta['min_wind_speed']); ?>–<?php echo escapeHtml($regatta['max_wind_speed']); ?> kn; <?php echo escapeHtml($regatta['preferred_wind_direction'] ?: 'bet kuri kryptis'); ?></td>
                            <td class="table-actions">
                                <a class="action-button action-button-secondary" href="regattas.php?edit=<?php echo (int) $regatta['id']; ?>">Redaguoti regatą</a>
                                <a class="action-button" href="regattas.php?report=<?php echo (int) $regatta['id']; ?>">Sugeneruoti ataskaitą</a>
                                <form method="post" action="regattas.php" onsubmit="return confirm('Ištrinti šią regatą?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="regatta_id" value="<?php echo (int) $regatta['id']; ?>">
                                    <button class="nav-button" type="submit">Ištrinti</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </section>

        <?php if ($report !== null): ?>
            <section id="regatta-report" class="content-card" aria-labelledby="report-title">
                <h2 id="report-title">Orų tinkamumo ataskaita: <?php echo escapeHtml($report['regatta']['name']); ?></h2>
                <p><?php echo escapeHtml(formatUtcForVilnius($report['regatta']['starts_at'])) . ' – ' . escapeHtml(formatUtcForVilnius($report['regatta']['ends_at'])); ?> · <?php echo escapeHtml($report['regatta']['region_name']); ?></p>
                <?php if (count($report['rows']) === 0): ?>
                    <p class="notice notice-warning">Pasirinktų laikotarpių prognozių nėra.</p>
                <?php else: ?>
                    <div class="table-scroll"><table>
                        <thead><tr><th>Laiko intervalas</th><th>Vėjas</th><th>Kryptis</th><th>Vėjo kriterijus</th><th>Krypties kriterijus</th><th>Tinkamumas</th></tr></thead>
                        <tbody>
                        <?php foreach ($report['rows'] as $row): ?>
                            <tr>
                                <td><?php echo escapeHtml(formatUtcForVilnius($row['forecast_time'])) . '–' . escapeHtml(formatUtcForVilnius($row['interval_end'])); ?></td>
                                <td><?php echo escapeHtml($row['wind_speed']); ?> kn</td>
                                <td><?php echo $row['direction_name'] ?: 'Nėra duomenų'; ?></td>
                                <td><?php echo $row['wind_matches'] ? 'Atitinka' : 'Neatitinka'; ?></td>
                                <td><?php echo $row['direction_matches'] ? 'Atitinka' : 'Neatitinka'; ?></td>
                                <td><strong><?php echo $row['suitable'] ? 'Tinka' : 'Netinka'; ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>
            <script>
                document.getElementById('regatta-report').scrollIntoView({ behavior: 'smooth', block: 'start' });
            </script>
        <?php endif; ?>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
