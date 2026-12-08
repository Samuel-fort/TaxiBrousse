<?php
class CustomerController
{
    public static function index()
    {
        Auth::requireRole('user');

        $request = Flight::request();
        $requestedPage = $request->query->page;
        if (!is_scalar($requestedPage) || !ctype_digit((string)$requestedPage)) {
            $requestedPage = 1;
        }

        $repository = new CustomerRepository(Flight::db());
        $paginationService = new PaginationService();
        $queryString = http_build_query($request->query->getData());
        $pagination = $paginationService->create(
            $repository->countActive(),
            $requestedPage,
            10,
            '/clients',
            $request->query->getData()
        );
        $customers = $repository->findActivePage(10, $pagination['offset']);
        foreach ($customers as &$customer) {
            $customer['detail_url'] = '/clients/' . (int)$customer['id']
                . ($queryString !== '' ? '?' . $queryString : '');
            $customer['edit_url'] = '/clients/' . (int)$customer['id'] . '/edit'
                . ($queryString !== '' ? '?' . $queryString : '');
        }
        unset($customer);

        render('customers/index', array(
            'title' => 'Passagers',
            'customers' => $customers,
            'pagination' => $pagination,
            'newUrl' => '/clients/new' . self::querySuffix($request->query->getData())
        ));
    }

    public static function createForm()
    {
        Auth::requireRole('user');
        $request = Flight::request();
        $listUrl = self::listUrl($request->query->getData());

        self::renderForm(
            array('last_name' => '', 'first_name' => '', 'phone' => '', 'cin' => ''),
            array('last_name' => '', 'first_name' => '', 'phone' => '', 'cin' => ''),
            'Nouveau passager',
            '/clients' . self::querySuffix($request->query->getData()),
            $listUrl
        );
    }

    public static function create()
    {
        Auth::requireRole('user');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/clients/new' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new CustomerRepository(Flight::db());
        $service = new CustomerService($repository);
        $result = $service->create(self::formInput($request));
        if (!$result['valid']) {
            self::renderForm(
                $result['values'],
                $result['errors'],
                'Nouveau passager',
                '/clients' . self::querySuffix($request->query->getData()),
                self::listUrl($request->query->getData())
            );
            return;
        }

        flash('success', 'Le passager a été ajouté.');
        Flight::redirect(self::listUrl($request->query->getData()));
        exit;
    }

    public static function edit($id)
    {
        Auth::requireRole('user');
        $customer = self::findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $queryParams = Flight::request()->query->getData();
        self::renderForm(
            $customer,
            array('last_name' => '', 'first_name' => '', 'phone' => '', 'cin' => ''),
            'Modifier le passager',
            '/clients/' . (int)$id . '/edit' . self::querySuffix($queryParams),
            self::listUrl($queryParams)
        );
    }

    public static function update($id)
    {
        Auth::requireRole('user');
        $request = Flight::request();
        $customer = self::findCustomerOr404($id);
        if ($customer === null) {
            return;
        }
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/clients/' . (int)$id . '/edit' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new CustomerRepository(Flight::db());
        $service = new CustomerService($repository);
        $result = $service->update((int)$id, self::formInput($request));
        if (!$result['valid']) {
            self::renderForm(
                $result['values'],
                $result['errors'],
                'Modifier le passager',
                '/clients/' . (int)$id . '/edit' . self::querySuffix($request->query->getData()),
                self::listUrl($request->query->getData())
            );
            return;
        }
        if (!$result['updated']) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        flash('success', 'Les informations du passager ont été modifiées.');
        Flight::redirect(self::listUrl($request->query->getData()));
        exit;
    }

    public static function confirmDelete($id)
    {
        Auth::requireRole('user');
        $customer = self::findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $queryParams = Flight::request()->query->getData();
        render('customers/delete', array(
            'title' => 'Supprimer un passager',
            'customer' => $customer,
            'action' => '/clients/' . (int)$id . '/delete' . self::querySuffix($queryParams),
            'cancelUrl' => '/clients/' . (int)$id . self::querySuffix($queryParams)
        ));
    }

    public static function delete($id)
    {
        Auth::requireRole('user');
        $request = Flight::request();
        $customer = self::findCustomerOr404($id);
        if ($customer === null) {
            return;
        }
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/clients/' . (int)$id . '/delete' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new CustomerRepository(Flight::db());
        if ($repository->softDeleteIfNoUpcomingConfirmedOrders((int)$id)) {
            flash('success', 'Le passager a été supprimé.');
            Flight::redirect(self::listUrl($request->query->getData()));
            exit;
        }

        if (!$repository->findActiveById((int)$id)) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        if ($repository->hasUpcomingConfirmedOrders((int)$id)) {
            flash(
                'danger',
                'Suppression impossible : ce passager a une réservation confirmée pour un départ à venir.'
            );
        } else {
            flash('danger', 'Le passager n’a pas pu être supprimé. Réessayez.');
        }
        Flight::redirect('/clients/' . (int)$id . '/delete' . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function show($id)
    {
        Auth::requireRole('user');

        if (!is_string($id) || !ctype_digit($id) || (int)$id < 1) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        $repository = new CustomerRepository(Flight::db());
        $rows = $repository->findActiveWithOrders((int)$id);
        if (empty($rows)) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        $firstRow = $rows[0];
        $customer = array(
            'id' => $firstRow['customer_id'],
            'last_name' => $firstRow['last_name'],
            'first_name' => $firstRow['first_name'],
            'phone' => $firstRow['phone'],
            'cin' => $firstRow['cin'],
            'created_at' => $firstRow['customer_created_at']
        );
        $orders = array();

        foreach ($rows as $row) {
            if ($row['order_id'] === null) {
                continue;
            }

            $orders[] = array(
                'id' => $row['order_id'],
                'status' => $row['order_status'],
                'paid' => $row['order_paid'],
                'created_at' => $row['order_created_at']
            );
        }

        $queryString = http_build_query(Flight::request()->query->getData());
        $returnUrl = '/clients' . ($queryString !== '' ? '?' . $queryString : '');

        render('customers/show', array(
            'title' => 'Passager',
            'customer' => $customer,
            'orders' => $orders,
            'returnUrl' => $returnUrl,
            'editUrl' => '/clients/' . (int)$id . '/edit'
                . self::querySuffix(Flight::request()->query->getData()),
            'deleteUrl' => '/clients/' . (int)$id . '/delete'
                . self::querySuffix(Flight::request()->query->getData())
        ));
    }

    private static function findCustomerOr404($id)
    {
        if (!is_string($id) || !ctype_digit($id) || (int)$id < 1) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return null;
        }

        $customer = (new CustomerRepository(Flight::db()))->findActiveById((int)$id);
        if (!$customer) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return null;
        }

        return $customer;
    }

    private static function renderForm(array $values, array $errors, $title, $action, $cancelUrl)
    {
        render('customers/form', array(
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'action' => $action,
            'cancelUrl' => $cancelUrl
        ));
    }

    private static function formInput($request)
    {
        return array(
            'last_name' => self::requestValue($request, 'last_name'),
            'first_name' => self::requestValue($request, 'first_name'),
            'phone' => self::requestValue($request, 'phone'),
            'cin' => self::requestValue($request, 'cin')
        );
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

    private static function listUrl(array $queryParams)
    {
        return '/clients' . self::querySuffix($queryParams);
    }

    private static function querySuffix(array $queryParams)
    {
        $queryString = http_build_query($queryParams);
        return $queryString !== '' ? '?' . $queryString : '';
    }
}
