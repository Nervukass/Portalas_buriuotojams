<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';

if (isLoggedIn()) {
    redirectTo('index.php');
}

$values = array(
    'name' => '',
    'email' => '',
    'role' => 'user',
);
$errors = array();
$verificationUrl = null;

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

    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = 'Slaptažodį turi sudaryti bent 8 simboliai.';
    }

    if ($password !== $passwordConfirmation) {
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
                $insertStatement = $database->prepare(
                    'INSERT INTO users (name, email, password_hash, role, email_verified_at, verification_token)
                     VALUES (:name, :email, :password_hash, :role, NULL, :verification_token)'
                );
                $insertStatement->execute(array(
                    ':name' => $values['name'],
                    ':email' => $values['email'],
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ':role' => $values['role'],
                    ':verification_token' => $verificationToken,
                ));

                $verificationUrl = 'verify.php?token=' . rawurlencode($verificationToken);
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

            <?php if ($verificationUrl !== null): ?>
                <p class="notice notice-success"><strong>Registracija sėkminga.</strong> El. laiškų siuntimas šiame etape dar neįjungtas, todėl vietiniam demonstravimui atidarykite šią vienkartinę patvirtinimo nuorodą:</p>
                <p class="verification-link"><a href="<?php echo escapeHtml($verificationUrl); ?>">Patvirtinti el. pašto adresą</a></p>
                <p class="form-help">Nuoroda veiks vieną kartą. Po patvirtinimo galėsite prisijungti.</p>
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
                    <input id="password" name="password" type="password" minlength="8" required>

                    <label for="password_confirmation">Pakartokite slaptažodį</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required>

                    <button class="primary-button" type="submit">Registruotis</button>
                </form>
                <p class="form-help">Jau turite paskyrą? <a href="login.php">Prisijunkite.</a></p>
            <?php endif; ?>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
