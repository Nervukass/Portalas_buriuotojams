<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';

if (isLoggedIn()) {
    redirectTo('index.php');
}

$email = '';
$error = null;

if (isPostRequest()) {
    requireValidCsrfToken();
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)) {
        $error = 'Įveskite el. pašto adresą.';
    } else {
        try {
            $database = getDatabaseConnection();
            $userStatement = $database->prepare(
                'SELECT id, name, email, password_hash, role, email_verified_at
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $userStatement->execute(array(':email' => $email));
            $user = $userStatement->fetch();

            if ($user === false || !password_verify($password, $user['password_hash'])) {
                $error = 'Neteisingas el. pašto adresas arba slaptažodis.';
            } elseif ($user['email_verified_at'] === null) {
                $error = 'Jūsų el. pašto adresas dar nepatvirtintas. Patikrinkite savo el. paštą.';
            } else {
                loginUser($user);
                setFlashMessage('success', 'Sėkmingai prisijungėte.');
                redirectTo('index.php');
            }
        } catch (Throwable $exception) {
            $error = 'Prisijungimo šiuo metu nepavyko atlikti. Bandykite vėliau.';
        }
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prisijungimas | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('login'); ?>
    <main class="form-page container">
        <section class="form-card" aria-labelledby="page-title">
            <p class="eyebrow">Paskyra</p>
            <h1 id="page-title">Prisijungimas</h1>
            <?php if ($error !== null): ?>
                <p class="notice notice-error" role="alert"><?php echo escapeHtml($error); ?></p>
                <?php if (strpos($error, 'dar nepatvirtintas') !== false): ?>
                    <p><a class="primary-link" href="resend_verification.php?email=<?php echo rawurlencode($email); ?>">Išsiųsti naują patvirtinimo nuorodą</a></p>
                <?php endif; ?>
            <?php endif; ?>
            <form method="post" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                <label for="email">El. pašto adresas</label>
                <input id="email" name="email" type="email" maxlength="255" required value="<?php echo escapeHtml($email); ?>">

                <label for="password">Slaptažodis</label>
                <input id="password" name="password" type="password">

                <button class="primary-button" type="submit">Prisijungti</button>
            </form>
            <p class="form-help">Neturite paskyros? <a href="register.php">Registruokitės.</a></p>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
