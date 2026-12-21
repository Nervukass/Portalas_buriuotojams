<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';

$isVerified = false;
$message = 'Patvirtinimo nuoroda neteisinga, nebegalioja arba jau buvo panaudota.';
$token = isset($_GET['token']) ? $_GET['token'] : '';
$database = null;

if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $database = getDatabaseConnection();
        $database->beginTransaction();
        $tokenHash = hash('sha256', $token);
        $userStatement = $database->prepare(
            'SELECT id, email_verified_at, verification_expires_at
             FROM users
             WHERE verification_token = :token
             LIMIT 1
             FOR UPDATE'
        );
        $userStatement->execute(array(':token' => $tokenHash));
        $user = $userStatement->fetch();

        if ($user !== false) {
            if ($user['email_verified_at'] !== null) {
                $message = 'Šis el. pašto adresas jau patvirtintas.';
            } elseif ($user['verification_expires_at'] === null || strtotime($user['verification_expires_at'] . ' UTC') <= time()) {
                $message = 'Patvirtinimo nuoroda nebegalioja. Paprašykite naujos nuorodos.';
            } else {
                $verifyStatement = $database->prepare(
                    'UPDATE users
                     SET email_verified_at = UTC_TIMESTAMP(),
                         verification_token = NULL,
                         verification_expires_at = NULL,
                         verification_last_sent_at = NULL
                     WHERE id = :id
                       AND verification_token = :token
                       AND email_verified_at IS NULL
                       AND verification_expires_at > UTC_TIMESTAMP()'
                );
                $verifyStatement->execute(array(':id' => $user['id'], ':token' => $tokenHash));
                if ($verifyStatement->rowCount() === 1) {
                    $isVerified = true;
                    $message = 'Jūsų el. pašto adresas sėkmingai patvirtintas. Dabar galite prisijungti.';
                }
            }
        }
        $database->commit();
    } catch (Throwable $exception) {
        if ($database !== null && $database->inTransaction()) {
            $database->rollBack();
        }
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
