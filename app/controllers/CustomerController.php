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
        }
        unset($customer);

        render('customers/index', array(
            'title' => 'Passagers',
            'customers' => $customers,
            'pagination' => $pagination
        ));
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
            'returnUrl' => $returnUrl
        ));
    }
}
