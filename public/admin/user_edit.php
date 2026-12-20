<?php
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/includes/layout.php';

requireAdmin();

$administrator = getCurrentUser();
$userId = isPostRequest() && isset($_POST['user_id']) ? (int) $_POST['user_id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
$errors = array();
$editedUser = null;

try {
    $database = getDatabaseConnection();

    if ($userId < 1) {
        throw new RuntimeException('Vartotojas nepasirinktas.');
    }

    $userStatement = $database->prepare('SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1');
    $userStatement->execute(array(':id' => $userId));
    $editedUser = $userStatement->fetch();

    if ($editedUser === false) {
        $editedUser = null;
        throw new RuntimeException('Vartotojas nerastas.');
    }

    if (isPostRequest()) {
        requireValidCsrfToken();
        $originalRole = $editedUser['role'];
        $editedUser['name'] = isset($_POST['name']) ? trim($_POST['name']) : '';
        $editedUser['email'] = isset($_POST['email']) ? trim($_POST['email']) : '';
        $editedUser['role'] = isset($_POST['role']) ? $_POST['role'] : '';

        if ($editedUser['name'] === '' || strlen($editedUser['name']) > 100) {
            $errors[] = 'Įveskite vardą, ne ilgesnį nei 100 simbolių.';
        }

        if (!filter_var($editedUser['email'], FILTER_VALIDATE_EMAIL) || strlen($editedUser['email']) > 255) {
            $errors[] = 'Įveskite teisingą el. pašto adresą.';
        }

        if (!in_array($editedUser['role'], array('user', 'organizer', 'admin'), true)) {
            $errors[] = 'Pasirinkite leistiną vaidmenį.';
        }

        if ((int) $editedUser['id'] === (int) $administrator['id'] && $editedUser['role'] !== 'admin') {
            $errors[] = 'Negalite panaikinti savo administratoriaus vaidmens.';
        }

        if ($originalRole === 'admin' && $editedUser['role'] !== 'admin') {
            $adminCountStatement = $database->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
            $adminCountStatement->execute(array(':role' => 'admin'));

            if ((int) $adminCountStatement->fetchColumn() <= 1) {
                $errors[] = 'Negalima pakeisti paskutinio administratoriaus vaidmens.';
            }
        }

        if (count($errors) === 0) {
            $emailStatement = $database->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
            $emailStatement->execute(array(':email' => $editedUser['email'], ':id' => $editedUser['id']));

            if ($emailStatement->fetch() !== false) {
                $errors[] = 'Toks el. pašto adresas jau naudojamas.';
            }
        }

        if (count($errors) === 0) {
            $updateStatement = $database->prepare(
                'UPDATE users SET name = :name, email = :email, role = :role WHERE id = :id'
            );
            $updateStatement->execute(array(
                ':name' => $editedUser['name'],
                ':email' => $editedUser['email'],
                ':role' => $editedUser['role'],
                ':id' => $editedUser['id'],
            ));
            if ((int) $editedUser['id'] === (int) $administrator['id']) {
                loginUser($editedUser);
            }
            setFlashMessage('success', 'Vartotojo duomenys atnaujinti.');
            redirectTo('users.php');
        }
    }
} catch (Throwable $exception) {
    if ($editedUser === null) {
        $errors[] = $exception->getMessage();
    } else {
        $errors[] = 'Vartotojo duomenų nepavyko atnaujinti.';
    }
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vartotojo redagavimas | Portalas buriuotojams</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('admin'); ?>
    <main class="form-page container">
        <section class="form-card">
            <p class="eyebrow">Administratoriaus aplinka</p>
            <h1>Vartotojo redagavimas</h1>
            <?php if (count($errors) > 0): ?><div class="notice notice-error" role="alert"><ul class="notice-list"><?php foreach ($errors as $error): ?><li><?php echo escapeHtml($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <?php if ($editedUser !== null): ?>
                <form method="post" action="user_edit.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                    <input type="hidden" name="user_id" value="<?php echo (int) $editedUser['id']; ?>">
                    <label for="name">Vardas</label>
                    <input id="name" name="name" type="text" maxlength="100" required value="<?php echo escapeHtml($editedUser['name']); ?>">
                    <label for="email">El. pašto adresas</label>
                    <input id="email" name="email" type="email" maxlength="255" required value="<?php echo escapeHtml($editedUser['email']); ?>">
                    <label for="role">Vaidmuo</label>
                    <select id="role" name="role" required>
                        <option value="user"<?php echo $editedUser['role'] === 'user' ? ' selected' : ''; ?>>Vartotojas</option>
                        <option value="organizer"<?php echo $editedUser['role'] === 'organizer' ? ' selected' : ''; ?>>Regatų organizatorius</option>
                        <option value="admin"<?php echo $editedUser['role'] === 'admin' ? ' selected' : ''; ?>>Administratorius</option>
                    </select>
                    <button class="primary-button" type="submit">Išsaugoti pakeitimus</button>
                    <a class="secondary-link" href="users.php">Grįžti į sąrašą</a>
                </form>
            <?php else: ?>
                <p><a class="primary-link" href="users.php">Grįžti į vartotojų sąrašą</a></p>
            <?php endif; ?>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
