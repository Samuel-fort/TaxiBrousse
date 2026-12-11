<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $cookieParams = session_get_cookie_params();
    $cookieParams['httponly'] = true;
    $cookieParams['samesite'] = 'Lax';
    session_set_cookie_params($cookieParams);
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/Auth.php';
require_once __DIR__ . '/services/AuditLog.php';

Flight::register('db', 'PDO', array(
    'sqlite:' . DB_PATH,
    null,
    null,
    array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    )
), function ($pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON');
});

Flight::set('flight.views.path', __DIR__ . '/views');

$storagePath = dirname(__DIR__) . '/storage';
if (!is_dir($storagePath) && !mkdir($storagePath, 0775, true) && !is_dir($storagePath)) {
    throw new RuntimeException('Impossible de créer le répertoire de journalisation.');
}

Flight::map('notFound', function () {
    http_response_code(404);
    render('errors/404', array('title' => 'Page introuvable'));
});

Flight::map('error', function ($error) {
    log_error($error);

    http_response_code(500);
    render('errors/500', array('title' => 'Erreur serveur'));
});

foreach (glob(__DIR__ . '/routes/*.php') as $routeFile) {
    require_once $routeFile;
}

Auth::currentUser();
