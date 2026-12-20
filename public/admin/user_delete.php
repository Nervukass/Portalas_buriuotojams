<?php
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/includes/layout.php';

requireAdmin();

$administrator = getCurrentUser();
$userId = isPostRequest() && isset($_POST['user_id']) ? (int) $_POST['user_id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
$targetUser = null;
$error = null;

try {
    $database = getDatabaseConnection();

    if ($userId < 1) {
        throw new RuntimeException('Vartotojas nepasirinktas.');
    }

    $userStatement = $database->prepare('SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1');
    $userStatement->execute(array(':id' => $userId));
    $targetUser = $userStatement->fetch();

    if ($targetUser === false) {
        $targetUser = null;
        throw new RuntimeException('Vartotojas nerastas.');
    }

    if ((int) $targetUser['id'] === (int) $administrator['id']) {
        throw new RuntimeException('Negalite ištrinti savo paskyros.');
    }

    if (isPostRequest()) {
        requireValidCsrfToken();

        if (!isset($_POST['confirm_delete'])) {
            throw new RuntimeException('Pažymėkite, kad patvirtinate vartotojo ištrynimą.');
        }

        if ($targetUser['role'] === 'admin') {
            $adminCountStatement = $database->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
            $adminCountStatement->execute(array(':role' => 'admin'));

            if ((int) $adminCountStatement->fetchColumn() <= 1) {
                throw new RuntimeException('Negalima ištrinti paskutinio administratoriaus.');
            }
        }

        $deleteStatement = $database->prepare('DELETE FROM users WHERE id = :id');
        $deleteStatement->execute(array(':id' => $targetUser['id']));
        setFlashMessage('success', 'Vartotojo paskyra ištrinta.');
        redirectTo('users.php');
    }
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vartotojo ištrynimas | Portalas buriuotojams</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('admin'); ?>
    <main class="form-page container">
        <section class="form-card status-card">
            <p class="eyebrow">Administratoriaus aplinka</p>
            <h1>Vartotojo ištrynimas</h1>
            <?php if ($error !== null): ?>
                <p class="notice notice-error" role="alert"><?php echo escapeHtml($error); ?></p>
                <p><a class="primary-link" href="users.php">Grįžti į vartotojų sąrašą</a></p>
            <?php elseif ($targetUser !== null): ?>
                <p>Ar tikrai norite ištrinti vartotoją <strong><?php echo escapeHtml($targetUser['name']); ?></strong> (<?php echo escapeHtml($targetUser['email']); ?>)? Susiję nustatymai ir pranešimai taip pat bus pašalinti.</p>
                <form method="post" action="user_delete.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                    <input type="hidden" name="user_id" value="<?php echo (int) $targetUser['id']; ?>">
                    <label class="checkbox-label" for="confirm_delete"><input id="confirm_delete" name="confirm_delete" type="checkbox" value="1" required> Patvirtinu, kad noriu ištrinti šį vartotoją.</label>
                    <button class="danger-button" type="submit">Ištrinti vartotoją</button>
                    <a class="secondary-link" href="users.php">Atšaukti</a>
                </form>
            <?php endif; ?>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
