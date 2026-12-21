<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';
require_once __DIR__ . '/../app/services/EmailService.php';

if (isLoggedIn()) {
    redirectTo('index.php');
}

$values = array(
    'name' => '',
    'email' => '',
    'role' => 'user',
);
$errors = array();
$registrationComplete = false;
$emailSent = false;
$emailError = null;

if (isPostRequest()) {
    requireValidCsrfToken();

    $values['name'] = isset($_POST['name']) ? trim($_POST['name']) : '';
    $values['email'] = isset($_POST['email']) ? trim($_POST['email']) : '';
    $values['role'] = isset($_POST['role']) ? $_POST['role'] : 'user';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $passwordConfirmation = isset($_POST['password_confirmation']) ? $_POST['password_confirmation'] : '';

    if ($values['name'] === '' || strlen($values['name']) > 100) {
        $errors[] = 'Įveskite vardą, ne ilgesnį nei 100 simbolių.';
    }

    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 255) {
        $errors[] = 'Įveskite teisingą el. pašto adresą.';
    }

    if (!in_array($values['role'], array('user', 'organizer'), true)) {
        $errors[] = 'Pasirinkite leistiną paskyros tipą.';
    }

    if (!is_string($password) || !is_string($passwordConfirmation)) {
        $errors[] = 'Neteisingai įvestas slaptažodis.';
    } elseif ($password !== $passwordConfirmation) {
        $errors[] = 'Slaptažodžiai nesutampa.';
    }

    if (count($errors) === 0) {
        try {
            $database = getDatabaseConnection();
            $existingUserStatement = $database->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $existingUserStatement->execute(array(':email' => $values['email']));

            if ($existingUserStatement->fetch() !== false) {
                $errors[] = 'Tokia el. pašto paskyra jau užregistruota.';
            } else {
                $verificationToken = bin2hex(random_bytes(32));
                $verificationHash = hash('sha256', $verificationToken);
                $insertStatement = $database->prepare(
                    'INSERT INTO users (name, email, password_hash, role, email_verified_at, verification_token, verification_expires_at, verification_last_sent_at)
                     VALUES (:name, :email, :password_hash, :role, NULL, :verification_token, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR), UTC_TIMESTAMP())'
                );
                $insertStatement->execute(array(
                    ':name' => $values['name'],
                    ':email' => $values['email'],
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':role' => $values['role'],
                    ':verification_token' => $verificationHash,
                ));

                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = isset($_SERVER['HTTP_HOST']) ? preg_replace('/[^a-zA-Z0-9\\.\\-:\\[\\]]/', '', $_SERVER['HTTP_HOST']) : 'localhost';
                $verificationUrl = $scheme . '://' . $host . '/verify.php?token=' . rawurlencode($verificationToken);
                $registrationComplete = true;
                try {
                    $emailService = new EmailService();
                    $emailService->sendVerificationEmail($values['email'], $values['name'], $verificationUrl);
                    $emailSent = true;
                } catch (Throwable $exception) {
                    error_log('Portal patvirtinimo laiško siuntimo klaida: ' . $exception->getMessage());
                    $emailError = 'Paskyra sukurta, tačiau patvirtinimo laiško išsiųsti nepavyko. SMTP gali būti nesukonfigūruotas arba laikinai nepasiekiamas.';
                }
            }
        } catch (Throwable $exception) {
            $errors[] = 'Registracijos šiuo metu nepavyko užbaigti. Bandykite vėliau.';
        }
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registracija | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('register'); ?>
    <main class="form-page container">
        <section class="form-card" aria-labelledby="page-title">
            <p class="eyebrow">Nauja paskyra</p>
            <h1 id="page-title">Registracija</h1>

            <?php if ($registrationComplete): ?>
                <?php if ($emailSent): ?>
                    <p class="notice notice-success"><strong>Registracija sėkminga.</strong> Patvirtinimo laiškas išsiųstas nurodytu el. pašto adresu. Patikrinkite paštą ir paspauskite nuorodą.</p>
                <?php else: ?>
                    <p class="notice notice-error" role="alert"><?php echo escapeHtml($emailError); ?></p>
                    <p><a class="primary-link" href="resend_verification.php?email=<?php echo rawurlencode($values['email']); ?>">Paprašyti naujos patvirtinimo nuorodos</a></p>
                <?php endif; ?>
                <p class="form-help">Nuoroda galioja 24 valandas. Nepatvirtintas paskyras prisijungti negalima.</p>
            <?php else: ?>
                <?php if (count($errors) > 0): ?>
                    <div class="notice notice-error" role="alert">
                        <ul class="notice-list">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo escapeHtml($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="register.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                    <label for="name">Vardas</label>
                    <input id="name" name="name" type="text" maxlength="100" required value="<?php echo escapeHtml($values['name']); ?>">

                    <label for="email">El. pašto adresas</label>
                    <input id="email" name="email" type="email" maxlength="255" required value="<?php echo escapeHtml($values['email']); ?>">

                    <label for="role">Paskyros tipas</label>
                    <select id="role" name="role" required>
                        <option value="user"<?php echo $values['role'] === 'user' ? ' selected' : ''; ?>>Registruotas vartotojas</option>
                        <option value="organizer"<?php echo $values['role'] === 'organizer' ? ' selected' : ''; ?>>Regatų organizatorius</option>
                    </select>

                    <label for="password">Slaptažodis</label>
                    <input id="password" name="password" type="password">

                    <label for="password_confirmation">Pakartokite slaptažodį</label>
                    <input id="password_confirmation" name="password_confirmation" type="password">

                    <button class="primary-button" type="submit">Registruotis</button>
                </form>
                <p class="form-help">Jau turite paskyrą? <a href="login.php">Prisijunkite.</a></p>
            <?php endif; ?>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
