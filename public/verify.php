<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';

$isVerified = false;
$message = 'Patvirtinimo nuoroda neteisinga, nebegalioja arba jau buvo panaudota.';
$token = isset($_GET['token']) ? $_GET['token'] : '';

if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $database = getDatabaseConnection();
        $userStatement = $database->prepare(
            'SELECT id FROM users WHERE verification_token = :token AND email_verified_at IS NULL LIMIT 1'
        );
        $userStatement->execute(array(':token' => $token));
        $user = $userStatement->fetch();

        if ($user !== false) {
            $verifyStatement = $database->prepare(
                'UPDATE users
                 SET email_verified_at = NOW(), verification_token = NULL
                 WHERE id = :id AND verification_token = :token AND email_verified_at IS NULL'
            );
            $verifyStatement->execute(array(':id' => $user['id'], ':token' => $token));

            if ($verifyStatement->rowCount() === 1) {
                $isVerified = true;
                $message = 'El. pašto adresas patvirtintas. Dabar galite prisijungti.';
            }
        }
    } catch (Throwable $exception) {
        $message = 'Patvirtinimo šiuo metu nepavyko užbaigti. Bandykite vėliau.';
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>El. pašto patvirtinimas | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader(''); ?>
    <main class="form-page container">
        <section class="form-card status-card">
            <h1>El. pašto patvirtinimas</h1>
            <p class="notice notice-<?php echo $isVerified ? 'success' : 'error'; ?>" role="status"><?php echo escapeHtml($message); ?></p>
            <p><a class="primary-link" href="login.php">Į prisijungimo puslapį</a></p>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
