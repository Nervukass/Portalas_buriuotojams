<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/includes/layout.php';

requireLogin();
$user = getCurrentUser();
$database = getDatabaseConnection();
$pageError = null;
$selectedId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
if (!in_array($filter, array('all', 'unread', 'read'), true)) {
    $filter = 'all';
}

try {
    if (isPostRequest()) {
        requireValidCsrfToken();
        $notificationId = isset($_POST['notification_id']) ? (int) $_POST['notification_id'] : 0;
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($notificationId > 0 && $action === 'mark_read') {
            $statement = $database->prepare(
                'UPDATE notifications
                 SET is_read = 1, read_at = COALESCE(read_at, UTC_TIMESTAMP())
                 WHERE id = :id AND user_id = :user_id'
            );
            $statement->execute(array(':id' => $notificationId, ':user_id' => $user['id']));
        } elseif ($notificationId > 0 && $action === 'delete') {
            $statement = $database->prepare(
                'DELETE FROM notifications WHERE id = :id AND user_id = :user_id'
            );
            $statement->execute(array(':id' => $notificationId, ':user_id' => $user['id']));
        }
        redirectTo('messages.php');
    }

    $selectedMessage = null;
    if ($selectedId > 0) {
        $statement = $database->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = COALESCE(read_at, UTC_TIMESTAMP())
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(array(':id' => $selectedId, ':user_id' => $user['id']));

        $statement = $database->prepare(
            'SELECT id, title, message, is_read, read_at, created_at, sent_at
             FROM notifications
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(array(':id' => $selectedId, ':user_id' => $user['id']));
        $selectedMessage = $statement->fetch();
        if ($selectedMessage === false) {
            $selectedMessage = null;
            $pageError = 'Žinutė nerasta arba ji nepriklauso jūsų paskyrai.';
        }
    }

    $where = 'WHERE user_id = :user_id';
    if ($filter === 'unread') {
        $where .= ' AND is_read = 0';
    } elseif ($filter === 'read') {
        $where .= ' AND is_read = 1';
    }
    $statement = $database->prepare(
        'SELECT id, title, message, is_read, created_at, sent_at
         FROM notifications ' . $where . '
         ORDER BY created_at DESC, id DESC'
    );
    $statement->execute(array(':user_id' => $user['id']));
    $messages = $statement->fetchAll();
} catch (Throwable $exception) {
    $pageError = 'Žinučių nepavyko įkelti. Patikrinkite duomenų bazės migraciją.';
    $messages = array();
    $selectedMessage = null;
}

function formatMessageDate($value)
{
    if ($value === null || $value === '') {
        return '';
    }
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);
    return $date === false ? escapeHtml($value) : escapeHtml($date->format('Y-m-d H:i'));
}

function messagePreview($value)
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth((string) $value, 0, 140, '…', 'UTF-8');
    }
    $value = (string) $value;
    return strlen($value) > 140 ? substr($value, 0, 137) . '...' : $value;
}
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Žinutės | Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php renderSiteHeader('messages'); ?>
    <main class="content-page container">
        <section class="page-heading">
            <p class="eyebrow">Vartotojo aplinka</p>
            <h1>Žinutės</h1>
            <p>Čia matomos jūsų orų įspėjimų žinutės.</p>
        </section>
        <?php if ($pageError !== null): ?>
            <p class="notice notice-error" role="alert"><?php echo escapeHtml($pageError); ?></p>
        <?php endif; ?>

        <?php if ($selectedMessage !== null): ?>
            <section class="content-card message-detail" aria-labelledby="message-title">
                <a class="secondary-link message-back" href="messages.php">&larr; Grįžti į visas žinutes</a>
                <h2 id="message-title"><?php echo escapeHtml($selectedMessage['title'] ?: 'Žinutė'); ?></h2>
                <p class="message-date">Gauta: <?php echo formatMessageDate($selectedMessage['created_at'] ?: $selectedMessage['sent_at']); ?></p>
                <div class="message-body"><?php echo nl2br(escapeHtml($selectedMessage['message'])); ?></div>
                <form method="post" action="messages.php" class="message-delete-form">
                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                    <input type="hidden" name="notification_id" value="<?php echo (int) $selectedMessage['id']; ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="danger-button" type="submit" onclick="return confirm('Ištrinti šią žinutę?');">Ištrinti žinutę</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="content-card">
            <div class="message-filter" aria-label="Žinučių filtras">
                <a class="<?php echo $filter === 'all' ? 'active' : ''; ?>" href="messages.php?filter=all">Visos</a>
                <a class="<?php echo $filter === 'unread' ? 'active' : ''; ?>" href="messages.php?filter=unread">Neperskaitytos</a>
                <a class="<?php echo $filter === 'read' ? 'active' : ''; ?>" href="messages.php?filter=read">Perskaitytos</a>
            </div>
            <?php if (count($messages) === 0): ?>
                <p class="empty-state">Šiame filtre žinučių nėra.</p>
            <?php else: ?>
                <div class="message-list">
                    <?php foreach ($messages as $message): ?>
                        <article class="message-item<?php echo (int) $message['is_read'] === 0 ? ' unread' : ''; ?>">
                            <div>
                                <a class="message-title" href="messages.php?id=<?php echo (int) $message['id']; ?>&amp;filter=<?php echo escapeHtml($filter); ?>"><?php echo escapeHtml($message['title'] ?: 'Žinutė'); ?></a>
                                <p class="message-preview"><?php echo escapeHtml(messagePreview($message['message'])); ?></p>
                                <time><?php echo formatMessageDate($message['created_at'] ?: $message['sent_at']); ?></time>
                            </div>
                            <?php if ((int) $message['is_read'] === 0): ?>
                                <form method="post" action="messages.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml(getCsrfToken()); ?>">
                                    <input type="hidden" name="notification_id" value="<?php echo (int) $message['id']; ?>">
                                    <input type="hidden" name="action" value="mark_read">
                                    <button class="small-button" type="submit">Pažymėti perskaityta</button>
                                </form>
                            <?php else: ?>
                                <span class="read-label">Perskaityta</span>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <?php renderSiteFooter(); ?>
</body>
</html>
