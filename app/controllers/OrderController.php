<?php
class OrderController
{
    public static function createForm()
    {
        Auth::requireRole('user');
        self::renderForm(
            array('customer_id' => '', 'quantities' => array()),
            array('customer_id' => '', 'departures' => ''),
            array()
        );
    }

    public static function create()
    {
        $user = Auth::requireRole('user');
        $request = Flight::request();
        $customerId = self::requestValue($request, 'customer_id');
        $quantities = isset($request->data->quantities) ? $request->data->quantities : array();

        if (!verify_csrf_token(self::requestValue($request, 'csrf_token'))) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/orders');
            exit;
        }

        $pdo = Flight::db();
        $repository = new OrderRepository($pdo);
        $result = (new OrderService($pdo, $repository))->create(
            $user['id'],
            $customerId,
            $quantities
        );
        if (!$result['valid']) {
            self::renderForm($result['values'], $result['errors']);
            return;
        }

        flash('success', 'La réservation a été créée.');
        Flight::redirect('/orders');
        exit;
    }

    private static function renderForm(array $values, array $errors)
    {
        $repository = new OrderRepository(Flight::db());
        render('orders/form', array(
            'title' => 'Nouvelle réservation',
            'customers' => $repository->findActiveCustomers(),
            'products' => $repository->findUpcomingProducts(),
            'values' => $values,
            'errors' => $errors
        ));
    }

    private static function requestValue($request, $key)
    {
        $value = isset($request->data->$key) ? $request->data->$key : '';
        return is_scalar($value) ? (string)$value : '';
    }
}
