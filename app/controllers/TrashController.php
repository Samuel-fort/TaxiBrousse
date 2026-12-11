<?php
class TrashController
{
    public static function index()
    {
        Auth::requireRole('manager');

        render('trash/index', array(
            'title' => 'Corbeille',
            'items' => (new TrashRepository(Flight::db()))->findDeleted()
        ));
    }

    public static function restore($type, $id)
    {
        $manager = Auth::requireRole('manager');
        $request = Flight::request();
        $validTypes = array('customer', 'category', 'product', 'order');
        if (!in_array($type, $validTypes, true) || !is_string($id) || !ctype_digit($id) || (int)$id < 1) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        $token = isset($request->data->csrf_token) && is_scalar($request->data->csrf_token)
            ? (string)$request->data->csrf_token
            : '';
        if (!verify_csrf_token($token)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/trash');
            exit;
        }

        $restored = (new TrashRepository(Flight::db()))->restore($type, (int)$id);
        if ($restored) {
            AuditLog::record('restored', $type, (int)$id, (int)$manager['id']);
            flash('success', 'L’élément a été restauré.');
        } else {
            flash('danger', 'Restauration impossible : vérifiez que le parent est actif et que les places sont disponibles.');
        }
        Flight::redirect('/trash');
        exit;
    }
}
