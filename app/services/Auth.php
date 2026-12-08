<?php
class Auth
{
    private static $currentUserLoaded = false;
    private static $currentUser = null;

    public static function currentUser()
    {
        if (self::$currentUserLoaded) {
            return self::$currentUser;
        }

        self::$currentUserLoaded = true;
        if (!isset($_SESSION['user']['id']) || !is_numeric($_SESSION['user']['id'])) {
            return null;
        }

        $statement = Flight::db()->prepare(
            'SELECT id, last_name, first_name, email, role, status FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute(array((int)$_SESSION['user']['id']));
        $user = $statement->fetch();

        if (!$user || $user['status'] !== 'active'
            || !in_array($user['role'], array('user', 'manager', 'admin'), true)) {
            unset($_SESSION['user']);
            return null;
        }

        self::$currentUser = $user;
        $_SESSION['user'] = array(
            'id' => (int)$user['id'],
            'last_name' => $user['last_name'],
            'first_name' => $user['first_name'],
            'email' => $user['email'],
            'role' => $user['role']
        );

        return self::$currentUser;
    }

    public static function requireLogin()
    {
        $user = self::currentUser();
        if ($user === null) {
            Flight::redirect('/login');
            exit;
        }

        return $user;
    }

    public static function requireRole($requiredRole)
    {
        $user = self::requireLogin();
        $roleLevels = array('user' => 1, 'manager' => 2, 'admin' => 3);

        if (!isset($roleLevels[$requiredRole])
            || $roleLevels[$user['role']] < $roleLevels[$requiredRole]) {
            http_response_code(403);
            render('errors/403', array('title' => 'Accès interdit'));
            exit;
        }

        return $user;
    }

    public static function hasRole($requiredRole)
    {
        $user = self::currentUser();
        if ($user === null) {
            return false;
        }

        $roleLevels = array('user' => 1, 'manager' => 2, 'admin' => 3);
        return isset($roleLevels[$requiredRole])
            && $roleLevels[$user['role']] >= $roleLevels[$requiredRole];
    }
}
