<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/database.php';

function renderSiteHeader($activePage)
{
    $user = getCurrentUser();
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
    $prefix = strpos($scriptName, '/admin/') !== false ? '../' : '';
    $unreadCount = 0;
    if ($user !== null) {
        try {
            $database = getDatabaseConnection();
            $countStatement = $database->prepare(
                'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0'
            );
            $countStatement->execute(array(':user_id' => $user['id']));
            $unreadCount = (int) $countStatement->fetchColumn();
        } catch (Throwable $exception) {
            $unreadCount = 0;
        }
    }
    ?>
    <header class="site-header">
        <div class="container navigation">
            <a class="brand" href="<?php echo $prefix; ?>index.php" aria-label="Portalas buriuotojams – pradžia">
                <span class="brand-mark" aria-hidden="true">⌁</span>
                <span>Portalas buriuotojams</span>
            </a>
            <nav class="site-nav" aria-label="Pagrindinė navigacija">
                <a class="nav-link<?php echo $activePage === 'map' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>index.php">Žemėlapis</a>
                <?php if ($user === null): ?>
                    <a class="nav-link<?php echo $activePage === 'register' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>register.php">Registracija</a>
                    <a class="nav-link<?php echo $activePage === 'login' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>login.php">Prisijungti</a>
                <?php else: ?>
                    <a class="nav-link<?php echo $activePage === 'forecast' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>forecast.php">Prognozės</a>
                    <a class="nav-link<?php echo $activePage === 'preferences' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>preferences.php">Nustatymai</a>
                    <a class="nav-link<?php echo $activePage === 'reports' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>reports.php">Ataskaitos</a>
                    <a class="nav-link<?php echo $activePage === 'messages' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>messages.php">Žinutės<?php if ($unreadCount > 0): ?> <span class="unread-badge" aria-label="<?php echo $unreadCount; ?> neperskaitytos žinutės"><?php echo $unreadCount; ?></span><?php endif; ?></a>
                    <?php if ($user['role'] === 'organizer'): ?>
                        <a class="nav-link<?php echo $activePage === 'regattas' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>regattas.php">Regatos</a>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a class="nav-link<?php echo $activePage === 'admin' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>admin/users.php">Administravimas</a>
                        <a class="nav-link<?php echo $activePage === 'forecast_update' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>admin/forecasts.php">Atnaujinti prognozes</a>
                        <a class="nav-link<?php echo $activePage === 'smtp_test' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>admin/smtp_test.php">SMTP testas</a>
                        <a class="nav-link<?php echo $activePage === 'api' ? ' nav-link-active' : ''; ?>" href="<?php echo $prefix; ?>api_test.php">API testas</a>
                    <?php endif; ?>
                    <span class="nav-user">Sveiki, <?php echo escapeHtml($user['name']); ?></span>
                    <form class="logout-form" method="post" action="<?php echo $prefix; ?>logout.php">
                        <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                        <button class="nav-link nav-button" type="submit">Atsijungti</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <?php
}

function renderFlashMessages()
{
    $messages = getFlashMessages();

    foreach ($messages as $message) {
        $type = isset($message['type']) && $message['type'] === 'success' ? 'success' : 'error';
        ?>
        <p class="notice notice-<?php echo $type; ?>" role="status"><?php echo escapeHtml($message['message']); ?></p>
        <?php
    }
}

function renderSiteFooter()
{
    ?>
    <footer class="site-footer">
        <div class="container">Portalas buriuotojams</div>
    </footer>
    <?php
}
