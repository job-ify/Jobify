<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

/* Η αποσύνδεση γίνεται μόνο με POST + CSRF για να μην μπορεί να την προκαλέσει
   εξωτερικός σύνδεσμος. */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !csrf_valid($_POST['csrf'] ?? null)) {
    redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

redirect('login.php?logged_out=1');
