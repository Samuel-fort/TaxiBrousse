<?php
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash($type = null, $message = null)
{
    if ($type === null && $message === null) {
        $messages = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : array();
        unset($_SESSION['_flash']);
        return $messages;
    }

    $types = array('success', 'danger', 'warning', 'info');
    if (!in_array($type, $types, true) || !is_string($message) || $message === '') {
        throw new InvalidArgumentException('Le message flash est invalide.');
    }

    if (!isset($_SESSION['_flash'])) {
        $_SESSION['_flash'] = array();
    }
    $_SESSION['_flash'][] = array('type' => $type, 'message' => $message);
}

function csrf_token()
{
    if (!isset($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token($token)
{
    return is_string($token)
        && isset($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

function log_error(Throwable $error)
{
    $logEntry = sprintf("[%s] %s%s", date('c'), (string)$error, PHP_EOL);
    if (error_log($logEntry, 3, dirname(__DIR__) . '/storage/app.log') === false) {
        error_log('Impossible d’écrire dans storage/app.log.');
    }
}

function render($view, array $data = array())
{
    $currentUser = Auth::currentUser();
    $menuItems = require __DIR__ . '/menu.php';
    $menuItems = array_values(array_filter($menuItems, function ($item) {
        return isset($item['role']) && Auth::hasRole($item['role']);
    }));
    Flight::render($view, array_merge($data, array('csrfToken' => csrf_token())), 'content');
    Flight::render('layout', array(
        'title' => isset($data['title']) ? $data['title'] : 'Taxi-brousse',
        'menuItems' => $menuItems,
        'role' => $currentUser === null ? 'visitor' : $currentUser['role'],
        'messages' => flash()
    ));
}
