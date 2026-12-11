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

function audit_action_label($action)
{
    $labels = array(
        'created' => 'Création',
        'updated' => 'Modification',
        'deleted' => 'Suppression',
        'restored' => 'Restauration',
        'role_changed' => 'Changement de rôle',
        'status_changed' => 'Changement d’état',
        'payment_changed' => 'Changement de paiement',
        'cancelled' => 'Annulation',
        'password_reset' => 'Réinitialisation du mot de passe'
    );

    return isset($labels[$action]) ? $labels[$action] : (string)$action;
}

function audit_entity_label($entity)
{
    $labels = array(
        'customer' => 'Passager',
        'category' => 'Ligne',
        'product' => 'Départ',
        'order' => 'Réservation',
        'user' => 'Compte'
    );

    return isset($labels[$entity]) ? $labels[$entity] : (string)$entity;
}

function log_error(Throwable $error)
{
    $logEntry = sprintf("[%s] %s%s", date('c'), (string)$error, PHP_EOL);
    if (error_log($logEntry, 3, dirname(__DIR__) . '/storage/app.log') === false) {
        error_log('Impossible d’écrire dans storage/app.log.');
    }
}

function navigation_state($title, array $menuItems)
{
    $path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $path = rtrim(is_string($path) ? $path : '/', '/') ?: '/';
    $query = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_QUERY);
    $querySuffix = is_string($query) && $query !== '' ? '?' . $query : '';
    $activeUrl = null;
    foreach ($menuItems as &$item) {
        $item['active'] = $path === $item['url'] || strpos($path, $item['url'] . '/') === 0;
        if ($item['active']) {
            $activeUrl = $item['url'];
        }
    }
    unset($item);

    $breadcrumbs = array();
    if ($path === '/') {
        $breadcrumbs[] = array('label' => $title, 'url' => null);
    } else {
        $breadcrumbs[] = array('label' => 'Accueil', 'url' => '/');
        if ($activeUrl !== null) {
            $menuItem = null;
            foreach ($menuItems as $item) {
                if ($item['url'] === $activeUrl) {
                    $menuItem = $item;
                    break;
                }
            }

            if ($path === $activeUrl) {
                $breadcrumbs[] = array('label' => $title, 'url' => null);
            } else {
                $breadcrumbs[] = array(
                    'label' => $menuItem['label'],
                    'url' => $activeUrl . $querySuffix
                );
                $remainingPath = substr($path, strlen($activeUrl) + 1);
                $segments = explode('/', $remainingPath);
                if (isset($segments[0]) && ctype_digit($segments[0])) {
                    $recordUrl = $activeUrl . '/' . rawurlencode($segments[0]) . $querySuffix;
                    if (count($segments) === 1) {
                        $breadcrumbs[] = array('label' => $title, 'url' => null);
                    } else {
                        $breadcrumbs[] = array(
                            'label' => 'Fiche n°' . $segments[0],
                            'url' => $recordUrl
                        );
                        $breadcrumbs[] = array('label' => $title, 'url' => null);
                    }
                } else {
                    $breadcrumbs[] = array('label' => $title, 'url' => null);
                }
            }
        } else {
            $breadcrumbs[] = array('label' => $title, 'url' => null);
        }
    }

    return array('menuItems' => $menuItems, 'breadcrumbs' => $breadcrumbs);
}

function render($view, array $data = array())
{
    $currentUser = Auth::currentUser();
    $menuItems = require __DIR__ . '/menu.php';
    $menuItems = array_values(array_filter($menuItems, function ($item) {
        return isset($item['role']) && Auth::hasRole($item['role']);
    }));
    $navigation = navigation_state(
        isset($data['title']) ? $data['title'] : 'Taxi-brousse',
        $menuItems
    );
    Flight::render($view, array_merge($data, array(
        'csrfToken' => csrf_token(),
        'menuItems' => $navigation['menuItems']
    )), 'content');
    Flight::render('layout', array(
        'title' => isset($data['title']) ? $data['title'] : 'Taxi-brousse',
        'menuItems' => $navigation['menuItems'],
        'breadcrumbs' => $navigation['breadcrumbs'],
        'role' => $currentUser === null ? 'visitor' : $currentUser['role'],
        'messages' => flash()
    ));
}
