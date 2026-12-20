<?php
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/includes/layout.php';

requireAdmin();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$users = array();
$pageError = null;

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare(
        'SELECT id, name, email, role, email_verified_at
         FROM users
         WHERE name LIKE :name_search OR email LIKE :email_search
         ORDER BY id ASC'
    );
    $statement->execute(array(
        ':name_search' => '%' . $search . '%',
        ':email_search' => '%' . $search . '%',
    ));
    $users = $statement->fetchAll();
} catch (Throwable $exception) {
    $pageError = 'Nepavyko įkelti vartotojų sąrašo.';
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vartotojai | Portalas buriuotojams</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('admin'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Administratoriaus aplinka</p>
            <h1>Vartotojų sąrašas</h1>
            <p>Ieškokite, peržiūrėkite ir tvarkykite sistemoje registruotus vartotojus.</p>
        </section>

        <section class="content-card">
            <?php renderFlashMessages(); ?>
            <?php if ($pageError !== null): ?><p class="notice notice-error" role="alert"><?php echo escapeHtml($pageError); ?></p><?php endif; ?>
            <form class="filter-form" method="get" action="users.php">
                <label for="search">Paieška pagal vardą arba el. paštą</label>
                <div class="form-row">
                    <input id="search" name="search" type="search" maxlength="255" value="<?php echo escapeHtml($search); ?>">
                    <button class="primary-button" type="submit">Ieškoti</button>
                </div>
            </form>
        </section>

        <section class="content-card">
            <h2>Rasta vartotojų: <?php echo count($users); ?></h2>
            <?php if (count($users) === 0): ?>
                <p class="empty-state">Pagal pateiktą paiešką vartotojų nerasta.</p>
            <?php else: ?>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Vardas</th><th>El. paštas</th><th>Vaidmuo</th><th>El. paštas patvirtintas</th><th>Veiksmai</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $listedUser): ?>
                                <tr>
                                    <td><?php echo escapeHtml($listedUser['name']); ?></td>
                                    <td><?php echo escapeHtml($listedUser['email']); ?></td>
                                    <td><?php echo $listedUser['role'] === 'admin' ? 'Administratorius' : ($listedUser['role'] === 'organizer' ? 'Regatų organizatorius' : 'Vartotojas'); ?></td>
                                    <td><?php echo $listedUser['email_verified_at'] === null ? 'Ne' : 'Taip'; ?></td>
                                    <td><a href="user_edit.php?id=<?php echo (int) $listedUser['id']; ?>">Redaguoti</a> · <a class="danger-link" href="user_delete.php?id=<?php echo (int) $listedUser['id']; ?>">Ištrinti</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
