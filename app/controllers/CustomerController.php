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
        $pagination = $paginationService->create(
            $repository->countActive(),
            $requestedPage,
            10,
            '/clients',
            $request->query->getData()
        );

        render('customers/index', array(
            'title' => 'Passagers',
            'customers' => $repository->findActivePage(10, $pagination['offset']),
            'pagination' => $pagination
        ));
    }
}
