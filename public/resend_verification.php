<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/services/EmailService.php';

$email = isset($_POST['email']) ? trim($_POST['email']) : (isset($_GET['email']) ? trim($_GET['email']) : '');
$message = null;
$messageType = null;

if (isPostRequest()) {
    requireValidCsrfToken();
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Įveskite teisingą el. pašto adresą.';
        $messageType = 'error';
    } else {
        try {
            $database = getDatabaseConnection();
            $statement = $database->prepare(
                'SELECT id, name, email, email_verified_at, verification_last_sent_at
                 FROM users WHERE email = :email LIMIT 1'
            );
            $statement->execute(array(':email' => $email));
            $user = $statement->fetch();

            if ($user === false) {
                $message = 'Jeigu paskyra su šiuo adresu egzistuoja ir nėra patvirtinta, laikinai patikrinkite pašto dėžutę.';
                $messageType = 'success';
            } elseif ($user['email_verified_at'] !== null) {
                $message = 'Šis el. pašto adresas jau patvirtintas.';
                $messageType = 'success';
            } else {
                $lastSent = $user['verification_last_sent_at'];
                if ($lastSent !== null && strtotime($lastSent . ' UTC') > time() - 60) {
                    $message = 'Patvirtinimo laiškas neseniai išsiųstas. Naują prašymą galite pateikti po minutės.';
                    $messageType = 'error';
                } else {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $update = $database->prepare(
                        'UPDATE users
                         SET verification_token = :token,
                             verification_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR),
                             verification_last_sent_at = UTC_TIMESTAMP()
                         WHERE id = :id AND email_verified_at IS NULL'
                    );
                    $update->execute(array(':token' => $tokenHash, ':id' => $user['id']));

                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $host = isset($_SERVER['HTTP_HOST']) ? preg_replace('/[^a-zA-Z0-9\\.\\-:\\[\\]]/', '', $_SERVER['HTTP_HOST']) : 'localhost';
                    $verificationUrl = $scheme . '://' . $host . '/verify.php?token=' . rawurlencode($token);
                    $emailService = new EmailService();
                    $emailService->sendVerificationEmail($user['email'], $user['name'], $verificationUrl);
                    $message = 'Nauja patvirtinimo nuoroda išsiųsta.';
                    $messageType = 'success';
                }
            }
        } catch (Throwable $exception) {
            error_log('Portal pakartotinio patvirtinimo laiško klaida: ' . $exception->getMessage());
            $message = 'Patvirtinimo laiško išsiųsti nepavyko. Patikrinkite SMTP konfigūraciją arba bandykite vėliau.';
            $messageType = 'error';
        }
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nauja patvirtinimo nuoroda | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader(''); ?>
    <main class="form-page container">
        <section class="form-card">
            <h1>Nauja patvirtinimo nuoroda</h1>
            <?php if ($message !== null): ?>
                <p class="notice notice-<?php echo $messageType === 'success' ? 'success' : 'error'; ?>" role="status"><?php echo escapeHtml($message); ?></p>
            <?php endif; ?>
            <form method="post" action="resend_verification.php">
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                <label for="email">El. pašto adresas</label>
                <input id="email" name="email" type="email" maxlength="255" required value="<?php echo escapeHtml($email); ?>">
                <button class="primary-button" type="submit">Išsiųsti naują nuorodą</button>
            </form>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
