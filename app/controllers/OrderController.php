<?php
class OrderController
{
    public static function index()
    {
        Auth::requireRole('user');

        $request = Flight::request();
        $rawParams = $request->query->getData();
        $search = trim(self::queryValue($rawParams, 'q'));
        $filters = array();
        $status = self::queryValue($rawParams, 'status');
        if (in_array($status, array('confirmed', 'cancelled'), true)) {
            $filters['status'] = $status;
        }
        $paid = self::queryValue($rawParams, 'paid');
        if (in_array($paid, array('0', '1'), true)) {
            $filters['paid'] = $paid;
        }
        $sortLabels = array(
            'id' => 'Réservation',
            'customer_name' => 'Passager',
            'status' => 'État',
            'paid' => 'Paiement',
            'created_at' => 'Date de création'
        );
        $sort = self::queryValue($rawParams, 'sort', 'created_at');
        if (!isset($sortLabels[$sort])) {
            $sort = 'created_at';
        }
        $direction = self::queryValue($rawParams, 'direction', 'desc') === 'asc' ? 'asc' : 'desc';
        $queryParams = array('sort' => $sort, 'direction' => $direction);
        if ($search !== '') {
            $queryParams['q'] = $search;
        }
        foreach (array('status', 'paid') as $key) {
            if (isset($filters[$key])) {
                $queryParams[$key] = $filters[$key];
            }
        }
        $requestedPage = self::queryValue($rawParams, 'page', '1');
        if (!is_scalar($requestedPage) || !ctype_digit((string)$requestedPage)) {
            $requestedPage = 1;
        }

        $repository = new OrderRepository(Flight::db());
        $pagination = (new PaginationService())->create(
            $repository->countActive($search, $filters),
            $requestedPage,
            10,
            '/orders',
            $queryParams
        );
        if ($pagination['page'] > 1) {
            $queryParams['page'] = $pagination['page'];
        }
        $queryString = http_build_query($queryParams);
        $orders = $repository->findActivePage(
            10,
            $pagination['offset'],
            $search,
            $filters,
            $sort,
            $direction
        );
        foreach ($orders as &$order) {
            $order['detail_url'] = '/orders/' . (int)$order['id']
                . ($queryString !== '' ? '?' . $queryString : '');
        }
        unset($order);

        render('orders/index', array(
            'title' => 'Réservations',
            'orders' => $orders,
            'pagination' => $pagination,
            'newUrl' => '/orders/new' . self::querySuffix($queryParams),
            'search' => $search,
            'filters' => array(
                'status' => isset($filters['status']) ? $filters['status'] : '',
                'paid' => isset($filters['paid']) ? $filters['paid'] : ''
            ),
            'hasCriteria' => $search !== '' || !empty($filters),
            'sort' => $sort,
            'direction' => $direction,
            'sortLinks' => self::sortLinks($sortLabels, $sort, $direction, $queryParams),
            'sortStates' => self::sortStates($sortLabels, $sort, $direction)
        ));
    }

    public static function createForm()
    {
        Auth::requireRole('user');
        self::renderForm(
            array('customer_id' => '', 'quantities' => array()),
            array('customer_id' => '', 'departures' => ''),
            null,
            ''
        );
    }

    public static function create()
    {
        $user = Auth::requireRole('user');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/orders/new');
            exit;
        }

        $customerId = self::requestValue($request, 'customer_id');
        $quantities = isset($request->data->quantities) ? $request->data->quantities : array();
        $pdo = Flight::db();
        $repository = new OrderRepository($pdo);
        $result = (new OrderService($pdo, $repository))->create(
            $user['id'],
            $customerId,
            $quantities
        );
        if (!$result['valid']) {
            self::renderForm($result['values'], $result['errors'], null, '');
            return;
        }

        flash('success', 'La réservation a été créée.');
        AuditLog::record('created', 'order', (int)$result['order_id'], (int)$user['id']);
        Flight::redirect('/orders/' . $result['order_id']);
        exit;
    }

    public static function show($id)
    {
        Auth::requireRole('user');
        $rows = self::findOrderRowsOr404($id);
        if ($rows === null) {
            return;
        }

        $first = $rows[0];
        $order = array(
            'id' => $first['order_id'],
            'customer_id' => $first['customer_id'],
            'status' => $first['order_status'],
            'paid' => $first['order_paid'],
            'created_at' => $first['order_created_at'],
            'customer_name' => trim($first['customer_first_name'] . ' ' . $first['customer_last_name']),
            'customer_phone' => $first['customer_phone'],
            'user_name' => trim($first['user_first_name'] . ' ' . $first['user_last_name'])
        );
        $lines = array();
        $total = 0;
        foreach ($rows as $row) {
            if ($row['line_id'] === null) {
                continue;
            }
            $lineTotal = (int)$row['quantity'] * (int)$row['unit_price'];
            $total += $lineTotal;
            $lines[] = array(
                'product_id' => $row['product_id'],
                'category_name' => $row['category_name'],
                'departure_at' => $row['departure_at'],
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'total' => $lineTotal
            );
        }

        $request = Flight::request();
        $suffix = self::querySuffix($request->query->getData());
        $repository = new OrderRepository(Flight::db());
        $canEdit = $order['status'] === 'confirmed'
            && !$repository->orderHasPastOrDeletedProducts((int)$order['id']);
        render('orders/show', array(
            'title' => 'Réservation',
            'order' => $order,
            'lines' => $lines,
            'history' => AuditLog::history('order', (int)$order['id']),
            'total' => $total,
            'canEdit' => $canEdit,
            'canManage' => Auth::hasRole('manager'),
            'returnUrl' => '/orders' . $suffix,
            'editUrl' => '/orders/' . (int)$order['id'] . '/edit' . $suffix,
            'cancelUrl' => '/orders/' . (int)$order['id'] . '/cancel' . $suffix,
            'deleteUrl' => '/orders/' . (int)$order['id'] . '/delete' . $suffix,
            'paymentUrl' => '/orders/' . (int)$order['id'] . '/payment' . $suffix
        ));
    }

    public static function edit($id)
    {
        Auth::requireRole('user');
        $rows = self::findOrderRowsOr404($id);
        if ($rows === null) {
            return;
        }

        $first = $rows[0];
        if ($first['order_status'] !== 'confirmed') {
            flash('danger', 'Seules les réservations confirmées peuvent être modifiées.');
            Flight::redirect('/orders/' . (int)$id);
            exit;
        }

        $repository = new OrderRepository(Flight::db());
        if ($repository->orderHasPastOrDeletedProducts((int)$id)) {
            flash('danger', 'Cette réservation contient un départ passé ou supprimé et ne peut plus être modifiée.');
            Flight::redirect('/orders/' . (int)$id);
            exit;
        }

        $quantities = array();
        foreach ($rows as $row) {
            if ($row['line_id'] !== null) {
                $productId = (int)$row['product_id'];
                $quantities[$productId] = isset($quantities[$productId])
                    ? $quantities[$productId] + (int)$row['quantity']
                    : (int)$row['quantity'];
            }
        }

        self::renderForm(
            array('customer_id' => $first['customer_id'], 'quantities' => $quantities),
            array('customer_id' => '', 'departures' => ''),
            (int)$id,
            self::querySuffix(Flight::request()->query->getData())
        );
    }

    public static function update($id)
    {
        $user = Auth::requireRole('user');
        if (!self::validId($id)) {
            self::notFound();
            return;
        }
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/orders/' . (int)$id . '/edit');
            exit;
        }

        $customerId = self::requestValue($request, 'customer_id');
        $quantities = isset($request->data->quantities) ? $request->data->quantities : array();
        $pdo = Flight::db();
        $repository = new OrderRepository($pdo);
        $result = (new OrderService($pdo, $repository))->update(
            (int)$id,
            $customerId,
            $quantities
        );
        if (isset($result['state']) && $result['state'] === 'not_found') {
            self::notFound();
            return;
        }
        if (isset($result['state']) && $result['state'] === 'not_editable') {
            flash('danger', $result['errors']['order']);
            Flight::redirect('/orders/' . (int)$id);
            exit;
        }
        if (!$result['valid']) {
            self::renderForm(
                $result['values'],
                $result['errors'],
                (int)$id,
                self::querySuffix($request->query->getData())
            );
            return;
        }

        AuditLog::record('updated', 'order', (int)$id, (int)$user['id']);
        flash('success', 'La réservation a été modifiée.');
        Flight::redirect('/orders/' . (int)$id);
        exit;
    }

    public static function updatePayment($id)
    {
        $user = Auth::requireRole('user');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/orders/' . (int)$id);
            exit;
        }

        $paid = self::requestValue($request, 'paid');
        if (!self::validId($id) || !in_array($paid, array('0', '1'), true)) {
            self::notFound();
            return;
        }

        $repository = new OrderRepository(Flight::db());
        if (!$repository->findActiveOrder((int)$id)) {
            self::notFound();
            return;
        }
        if (!$repository->updatePayment((int)$id, (int)$paid)) {
            flash('danger', 'Le paiement ne peut être modifié que pour une réservation confirmée.');
        } else {
            AuditLog::record('payment_changed', 'order', (int)$id, (int)$user['id']);
            flash('success', (int)$paid === 1
                ? 'La réservation est marquée comme payée.'
                : 'La réservation est marquée comme non payée.');
        }

        Flight::redirect('/orders/' . (int)$id . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function confirmCancellation($id)
    {
        Auth::requireRole('user');
        $rows = self::findOrderRowsOr404($id);
        if ($rows === null) {
            return;
        }
        if ($rows[0]['order_status'] !== 'confirmed') {
            flash('danger', 'Cette réservation n’est pas confirmée et ne peut pas être annulée.');
            Flight::redirect('/orders/' . (int)$id);
            exit;
        }

        render('orders/confirm-cancel', array(
            'title' => 'Annuler une réservation',
            'orderId' => (int)$id,
            'customerName' => trim($rows[0]['customer_first_name'] . ' ' . $rows[0]['customer_last_name']),
            'action' => '/orders/' . (int)$id . '/cancel'
                . self::querySuffix(Flight::request()->query->getData()),
            'cancelUrl' => '/orders/' . (int)$id
                . self::querySuffix(Flight::request()->query->getData())
        ));
    }

    public static function cancel($id)
    {
        $user = Auth::requireRole('user');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/orders/' . (int)$id . self::querySuffix($request->query->getData()));
            exit;
        }
        if (!self::validId($id)) {
            self::notFound();
            return;
        }

        $repository = new OrderRepository(Flight::db());
        if (!$repository->findActiveOrder((int)$id)) {
            self::notFound();
            return;
        }
        if ($repository->cancel((int)$id)) {
            AuditLog::record('cancelled', 'order', (int)$id, (int)$user['id']);
            flash('success', 'La réservation a été annulée.');
        } else {
            flash('danger', 'Cette réservation n’est plus confirmée et ne peut pas être annulée.');
        }
        Flight::redirect('/orders/' . (int)$id . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function confirmDelete($id)
    {
        Auth::requireRole('manager');
        $rows = self::findOrderRowsOr404($id);
        if ($rows === null) {
            return;
        }

        render('orders/confirm-delete', array(
            'title' => 'Supprimer une réservation',
            'orderId' => (int)$id,
            'customerName' => trim($rows[0]['customer_first_name'] . ' ' . $rows[0]['customer_last_name']),
            'action' => '/orders/' . (int)$id . '/delete'
                . self::querySuffix(Flight::request()->query->getData()),
            'cancelUrl' => '/orders/' . (int)$id
                . self::querySuffix(Flight::request()->query->getData())
        ));
    }

    public static function delete($id)
    {
        $manager = Auth::requireRole('manager');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/orders/' . (int)$id . '/delete');
            exit;
        }
        if (!self::validId($id)) {
            self::notFound();
            return;
        }

        $repository = new OrderRepository(Flight::db());
        if (!$repository->findActiveOrder((int)$id)) {
            self::notFound();
            return;
        }
        if (!$repository->softDelete((int)$id)) {
            flash('danger', 'La réservation n’a pas pu être supprimée. Réessayez.');
            Flight::redirect('/orders/' . (int)$id . self::querySuffix($request->query->getData()));
            exit;
        }

        AuditLog::record('deleted', 'order', (int)$id, (int)$manager['id']);
        flash('success', 'La réservation a été supprimée.');
        Flight::redirect('/orders' . self::querySuffix($request->query->getData()));
        exit;
    }

    private static function findOrderRowsOr404($id)
    {
        if (!self::validId($id)) {
            self::notFound();
            return null;
        }

        $rows = (new OrderRepository(Flight::db()))->findActiveWithLines((int)$id);
        if (empty($rows)) {
            self::notFound();
            return null;
        }

        return $rows;
    }

    private static function renderForm(array $values, array $errors, $orderId, $querySuffix)
    {
        $repository = new OrderRepository(Flight::db());
        render('orders/form', array(
            'title' => $orderId === null ? 'Nouvelle réservation' : 'Modifier la réservation',
            'customers' => $repository->findActiveCustomers(),
            'products' => $repository->findUpcomingProducts($orderId),
            'values' => $values,
            'errors' => $errors,
            'action' => ($orderId === null ? '/orders' : '/orders/' . (int)$orderId . '/edit')
                . $querySuffix,
            'cancelUrl' => ($orderId === null ? '/orders' : '/orders/' . (int)$orderId)
                . $querySuffix,
            'orderId' => $orderId
        ));
    }

    private static function validId($id)
    {
        return is_string($id) && ctype_digit($id) && (int)$id > 0;
    }

    private static function notFound()
    {
        http_response_code(404);
        render('errors/404', array('title' => 'Page introuvable'));
    }

    private static function verifyCsrf($request)
    {
        return verify_csrf_token(self::requestValue($request, 'csrf_token'));
    }

    private static function requestValue($request, $key)
    {
        $value = isset($request->data->$key) ? $request->data->$key : '';
        return is_scalar($value) ? (string)$value : '';
    }

    private static function querySuffix(array $queryParams)
    {
        $queryString = http_build_query($queryParams);
        return $queryString !== '' ? '?' . $queryString : '';
    }

    private static function queryValue(array $queryParams, $key, $default = '')
    {
        if (!isset($queryParams[$key]) || !is_scalar($queryParams[$key])) {
            return $default;
        }

        return (string)$queryParams[$key];
    }

    private static function sortLinks(array $labels, $sort, $direction, array $queryParams)
    {
        unset($queryParams['page']);
        $links = array();
        foreach ($labels as $key => $label) {
            $params = $queryParams;
            $params['sort'] = $key;
            $params['direction'] = $sort === $key && $direction === 'asc' ? 'desc' : 'asc';
            $links[$key] = '/orders?' . http_build_query($params);
        }

        return $links;
    }

    private static function sortStates(array $labels, $sort, $direction)
    {
        $states = array();
        foreach ($labels as $key => $label) {
            $states[$key] = $sort === $key
                ? ($direction === 'asc' ? 'ascending' : 'descending')
                : 'none';
        }

        return $states;
    }
}
