<?php
require_once __DIR__ . '/../app/includes/auth.php';

if (!isPostRequest()) {
    redirectTo('index.php');
}

requireValidCsrfToken();
logoutUser();
setFlashMessage('success', 'Sėkmingai atsijungėte.');
redirectTo('index.php');
