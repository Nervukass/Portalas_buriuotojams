<?php
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/includes/layout.php';
require_once __DIR__ . '/../../app/services/EmailService.php';

requireAdmin();

$recipient = isset($_POST['recipient']) ? trim($_POST['recipient']) : '';
$pageMessage = null;
$pageMessageType = null;

if (isPostRequest()) {
    requireValidCsrfToken();
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $pageMessage = 'Įveskite teisingą gavėjo el. pašto adresą.';
        $pageMessageType = 'error';
    } else {
        try {
            (new EmailService())->sendTestEmail($recipient);
            $pageMessage = 'Bandomasis laiškas priimtas SMTP serverio ir išsiuntimo užklausa baigta sėkmingai.';
            $pageMessageType = 'success';
            error_log('Portal SMTP bandomasis laiškas sėkmingai priimtas gavėjui ' . $recipient . '.');
        } catch (Throwable $exception) {
            $pageMessage = 'Laiško išsiųsti nepavyko: ' . $exception->getMessage();
            $pageMessageType = 'error';
        }
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SMTP bandomasis laiškas | Portalas buriuotojams</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('smtp_test'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Administravimas</p>
            <h1>SMTP bandomasis laiškas</h1>
            <p>Patikrinkite Gmail SMTP konfigūraciją išsiųsdami bandomąjį laišką. Slaptažodis šiame puslapyje neįvedamas.</p>
        </section>
        <section class="content-card">
            <?php if ($pageMessage !== null): ?>
                <p class="notice notice-<?php echo $pageMessageType === 'success' ? 'success' : 'error'; ?>" role="status"><?php echo escapeHtml($pageMessage); ?></p>
            <?php endif; ?>
            <form method="post" action="smtp_test.php">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                <label for="recipient">Gavėjo el. pašto adresas</label>
                <input id="recipient" name="recipient" type="email" required value="<?php echo escapeHtml($recipient); ?>">
                <button class="primary-button" type="submit">Išsiųsti bandomąjį laišką</button>
            </form>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
