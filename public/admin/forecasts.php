<?php
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/includes/layout.php';
require_once __DIR__ . '/../../app/services/ForecastUpdateService.php';

requireAdmin();
$pageError = null;
if (isPostRequest()) {
    requireValidCsrfToken();
    try {
        $result = (new ForecastUpdateService(getDatabaseConnection()))->updateActiveRegions();
        $message = 'Atnaujinta regionų: ' . $result['regions_updated'] . '; įrašyta arba atnaujinta prognozių: ' . $result['forecasts_saved'] . '.';
        if (count($result['errors']) > 0) { $message .= ' Nepavyko: ' . implode(' ', $result['errors']); setFlashMessage('error', $message); }
        else { setFlashMessage('success', $message); }
        redirectTo('forecasts.php');
    } catch (Throwable $exception) { $pageError = 'Prognozių atnaujinti nepavyko. Bandykite vėliau.'; }
}
?>
<!doctype html><html lang="lt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Prognozių atnaujinimas | Portalas buriuotojams</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body><?php renderSiteHeader('forecast_update'); ?><main class="content-page container"><section class="page-heading"><p class="eyebrow">Administravimas</p><h1>Prognozių atnaujinimas</h1><p>Bus gautos 7 dienų valandinės Open-Meteo prognozės visiems aktyviems regionams.</p></section><section class="content-card"><?php renderFlashMessages(); ?><?php if ($pageError !== null): ?><p class="notice notice-error" role="alert"><?php echo escapeHtml($pageError); ?></p><?php endif; ?><p class="notice notice-warning">Atnaujinimas vykdomas serveryje ir gali užtrukti kelias sekundes. Jis nėra vykdomas atidarant pagrindinį puslapį.</p><form method="post" action="forecasts.php"><input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>"><button class="primary-button" type="submit">Atnaujinti prognozes</button></form><p class="form-help">Weather data by <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a>.</p></section></main><?php renderSiteFooter(); ?></body></html>
