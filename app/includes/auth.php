<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function isPostRequest()
{
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

function getCsrfToken()
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function isValidCsrfToken($token)
{
    return is_string($token) && hash_equals(getCsrfToken(), $token);
}

function requireValidCsrfToken()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    if (!isValidCsrfToken($token)) {
        http_response_code(400);
        exit('Neteisinga formos saugumo žyma. Perkraukite puslapį ir bandykite dar kartą.');
    }
}

function setFlashMessage($type, $message)
{
    if (!isset($_SESSION['flash_messages']) || !is_array($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = array();
    }

    $_SESSION['flash_messages'][] = array(
        'type' => $type,
        'message' => $message,
    );
}

function getFlashMessages()
{
    $messages = isset($_SESSION['flash_messages']) && is_array($_SESSION['flash_messages'])
        ? $_SESSION['flash_messages']
        : array();

    unset($_SESSION['flash_messages']);

    return $messages;
}

function getCurrentUser()
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    if (!isset($_SESSION['user']['id'], $_SESSION['user']['name'], $_SESSION['user']['role'])) {
        return null;
    }

    return $_SESSION['user'];
}

function isLoggedIn()
{
    return getCurrentUser() !== null;
}

function isAdmin()
{
    $user = getCurrentUser();

    return $user !== null && $user['role'] === 'admin';
}

function isOrganizer()
{
    $user = getCurrentUser();

    return $user !== null && $user['role'] === 'organizer';
}

function loginUser($user)
{
    session_regenerate_id(true);
    $_SESSION['user'] = array(
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    );
}

function logoutUser()
{
    unset($_SESSION['user']);
}

function redirectTo($path)
{
    header('Location: ' . $path);
    exit;
}

function requireLogin()
{
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Norėdami tęsti, prisijunkite prie paskyros.');
        redirectTo('login.php');
    }
}

function requireAdmin()
{
    if (!isAdmin()) {
        http_response_code(403);
        exit('Neturite teisės pasiekti šio puslapio.');
    }
}

function requireOrganizer()
{
    if (!isOrganizer()) {
        http_response_code(403);
        exit('Šis puslapis pasiekiamas tik regatų organizatoriui.');
    }
}
