<?php
class UserController
{
    public static function index()
    {
        Auth::requireRole('admin');

        $repository = new UserRepository(Flight::db());
        render('users/index', array(
            'title' => 'Comptes',
            'users' => $repository->findAll()
        ));
    }

    public static function updateStatus()
    {
        $admin = Auth::requireRole('admin');
        $request = Flight::request();

        if (!verify_csrf_token(self::requestValue($request, 'csrf_token'))) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/users');
            exit;
        }

        $id = (int)self::requestValue($request, 'id');
        $status = self::requestValue($request, 'status');

        if ($id <= 0 || !in_array($status, array('active', 'disabled'), true)) {
            flash('danger', 'Le compte ou son état est invalide.');
            Flight::redirect('/users');
            exit;
        }

        if ($id === (int)$admin['id']) {
            flash('danger', 'Vous ne pouvez pas modifier votre propre compte.');
            Flight::redirect('/users');
            exit;
        }

        $repository = new UserRepository(Flight::db());
        if (!$repository->updateStatus($id, $status)) {
            flash('danger', 'Le compte sélectionné est introuvable.');
            Flight::redirect('/users');
            exit;
        }

        AuditLog::record('status_changed', 'user', $id, (int)$admin['id']);
        $message = $status === 'active'
            ? 'Le compte a été activé.'
            : 'Le compte a été désactivé.';
        flash('success', $message);
        Flight::redirect('/users');
        exit;
    }

    public static function updateRole()
    {
        $admin = Auth::requireRole('admin');
        $request = Flight::request();

        if (!verify_csrf_token(self::requestValue($request, 'csrf_token'))) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/users');
            exit;
        }

        $id = (int)self::requestValue($request, 'id');
        $role = self::requestValue($request, 'role');

        if ($id <= 0 || !in_array($role, array('user', 'manager', 'admin'), true)) {
            flash('danger', 'Le compte ou son rôle est invalide.');
            Flight::redirect('/users');
            exit;
        }

        if ($id === (int)$admin['id']) {
            flash('danger', 'Vous ne pouvez pas modifier votre propre rôle.');
            Flight::redirect('/users');
            exit;
        }

        $repository = new UserRepository(Flight::db());
        if (!$repository->updateRole($id, $role)) {
            flash('danger', 'Le compte sélectionné est introuvable.');
            Flight::redirect('/users');
            exit;
        }

        AuditLog::record('role_changed', 'user', $id, (int)$admin['id']);
        flash('success', 'Le rôle du compte a été modifié.');
        Flight::redirect('/users');
        exit;
    }

    private static function requestValue($request, $key)
    {
        $value = isset($request->data->$key) ? $request->data->$key : '';
        return is_scalar($value) ? (string)$value : '';
    }
}
