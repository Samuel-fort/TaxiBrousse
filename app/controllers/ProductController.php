<?php
class ProductController
{
    public static function index()
    {
        Auth::requireRole('user');

        $request = Flight::request();
        $rawParams = $request->query->getData();
        $search = trim(self::queryValue($rawParams, 'q'));
        $filters = array();
        $categoryId = self::queryValue($rawParams, 'category_id');
        if (ctype_digit($categoryId) && (int)$categoryId > 0) {
            $filters['category_id'] = (int)$categoryId;
        }
        $date = self::queryValue($rawParams, 'date');
        if ($date !== '') {
            $filters['date'] = $date;
        }
        $sortLabels = array(
            'category_name' => 'Ligne',
            'departure_at' => 'Date de départ',
            'price' => 'Prix',
            'seats_remaining' => 'Places restantes'
        );
        $sort = self::queryValue($rawParams, 'sort', 'departure_at');
        if (!isset($sortLabels[$sort])) {
            $sort = 'departure_at';
        }
        $direction = self::queryValue($rawParams, 'direction', 'asc') === 'desc' ? 'desc' : 'asc';
        $queryParams = array('sort' => $sort, 'direction' => $direction);
        if ($search !== '') {
            $queryParams['q'] = $search;
        }
        foreach (array('category_id', 'date') as $key) {
            if (isset($filters[$key])) {
                $queryParams[$key] = $filters[$key];
            }
        }
        $requestedPage = self::queryValue($rawParams, 'page', '1');
        if (!is_scalar($requestedPage) || !ctype_digit((string)$requestedPage)) {
            $requestedPage = 1;
        }

        $repository = new ProductRepository(Flight::db());
        $categories = $repository->findActiveCategories();
        $pagination = (new PaginationService())->create(
            $repository->countActive($search, $filters),
            $requestedPage,
            10,
            '/products',
            $queryParams
        );
        if ($pagination['page'] > 1) {
            $queryParams['page'] = $pagination['page'];
        }
        $queryString = http_build_query($queryParams);
        $products = $repository->findActivePage(
            10,
            $pagination['offset'],
            $search,
            $filters,
            $sort,
            $direction
        );

        foreach ($products as &$product) {
            $suffix = $queryString !== '' ? '?' . $queryString : '';
            $product['detail_url'] = '/products/' . (int)$product['id'] . $suffix;
            if (Auth::hasRole('manager')) {
                $product['edit_url'] = '/products/' . (int)$product['id'] . '/edit' . $suffix;
                $product['delete_url'] = '/products/' . (int)$product['id'] . '/delete' . $suffix;
            }
        }
        unset($product);

        render('products/index', array(
            'title' => 'Départs',
            'products' => $products,
            'pagination' => $pagination,
            'canManage' => Auth::hasRole('manager'),
            'newUrl' => '/products/new' . self::querySuffix($queryParams),
            'search' => $search,
            'filters' => array(
                'category_id' => isset($filters['category_id']) ? $filters['category_id'] : '',
                'date' => isset($filters['date']) ? $filters['date'] : ''
            ),
            'categories' => $categories,
            'hasCriteria' => $search !== '' || !empty($filters),
            'sort' => $sort,
            'direction' => $direction,
            'sortLinks' => self::sortLinks($sortLabels, $sort, $direction, $queryParams),
            'sortStates' => self::sortStates($sortLabels, $sort, $direction)
        ));
    }

    public static function show($id)
    {
        Auth::requireRole('user');
        if (!self::validId($id)) {
            self::notFound();
            return;
        }

        $rows = (new ProductRepository(Flight::db()))->findActiveWithReservations((int)$id);
        if (empty($rows)) {
            self::notFound();
            return;
        }

        $first = $rows[0];
        $product = array(
            'id' => $first['product_id'],
            'category_id' => $first['category_id'],
            'category_name' => $first['category_name'],
            'departure_at' => $first['departure_at'],
            'price' => $first['price'],
            'seats' => $first['seats']
        );
        $reservations = array();
        foreach ($rows as $row) {
            if ($row['order_id'] === null) {
                continue;
            }

            $reservations[] = array(
                'id' => $row['order_id'],
                'status' => $row['order_status'],
                'paid' => $row['order_paid'],
                'created_at' => $row['order_created_at'],
                'customer_name' => trim(
                    (string)$row['customer_last_name'] . ' ' . (string)$row['customer_first_name']
                ),
                'customer_phone' => $row['customer_phone'],
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price']
            );
        }

        $queryParams = Flight::request()->query->getData();
        $suffix = self::querySuffix($queryParams);
        render('products/show', array(
            'title' => 'Départ',
            'product' => $product,
            'reservations' => $reservations,
            'history' => AuditLog::history('product', (int)$id),
            'returnUrl' => '/products' . $suffix,
            'canManage' => Auth::hasRole('manager'),
            'editUrl' => '/products/' . (int)$id . '/edit' . $suffix,
            'deleteUrl' => '/products/' . (int)$id . '/delete' . $suffix
        ));
    }

    public static function createForm()
    {
        Auth::requireRole('manager');
        $queryParams = Flight::request()->query->getData();
        self::renderForm(
            self::emptyValues(),
            self::emptyErrors(),
            (new ProductRepository(Flight::db()))->findActiveCategories(),
            'Nouveau départ',
            '/products' . self::querySuffix($queryParams),
            '/products' . self::querySuffix($queryParams)
        );
    }

    public static function create()
    {
        $manager = Auth::requireRole('manager');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/products/new' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new ProductRepository(Flight::db());
        $result = (new ProductService($repository))->create(self::formInput($request));
        if (!$result['valid']) {
            self::renderForm(
                $result['values'],
                $result['errors'],
                $repository->findActiveCategories(),
                'Nouveau départ',
                '/products' . self::querySuffix($request->query->getData()),
                '/products' . self::querySuffix($request->query->getData())
            );
            return;
        }

        AuditLog::record('created', 'product', $result['id'], (int)$manager['id']);
        flash('success', 'Le départ a été créé.');
        Flight::redirect('/products' . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function edit($id)
    {
        Auth::requireRole('manager');
        $product = self::findProductOr404($id);
        if ($product === null) {
            return;
        }

        $product['departure_at'] = str_replace(' ', 'T', substr($product['departure_at'], 0, 16));
        $queryParams = Flight::request()->query->getData();
        $suffix = self::querySuffix($queryParams);
        self::renderForm(
            $product,
            self::emptyErrors(),
            (new ProductRepository(Flight::db()))->findActiveCategories(),
            'Modifier le départ',
            '/products/' . (int)$id . '/edit' . $suffix,
            '/products' . $suffix
        );
    }

    public static function update($id)
    {
        $manager = Auth::requireRole('manager');
        $request = Flight::request();
        if (self::findProductOr404($id) === null) {
            return;
        }
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/products/' . (int)$id . '/edit' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new ProductRepository(Flight::db());
        $result = (new ProductService($repository))->update((int)$id, self::formInput($request));
        if (!$result['valid']) {
            $suffix = self::querySuffix($request->query->getData());
            self::renderForm(
                $result['values'],
                $result['errors'],
                $repository->findActiveCategories(),
                'Modifier le départ',
                '/products/' . (int)$id . '/edit' . $suffix,
                '/products' . $suffix
            );
            return;
        }
        if (!$result['updated']) {
            self::notFound();
            return;
        }

        AuditLog::record('updated', 'product', (int)$id, (int)$manager['id']);
        flash('success', 'Le départ a été modifié.');
        Flight::redirect('/products' . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function confirmDelete($id)
    {
        Auth::requireRole('manager');
        $product = self::findProductOr404($id);
        if ($product === null) {
            return;
        }

        $queryParams = Flight::request()->query->getData();
        $suffix = self::querySuffix($queryParams);
        render('products/delete', array(
            'title' => 'Supprimer un départ',
            'product' => $product,
            'action' => '/products/' . (int)$id . '/delete' . $suffix,
            'cancelUrl' => '/products/' . (int)$id . $suffix
        ));
    }

    public static function delete($id)
    {
        $manager = Auth::requireRole('manager');
        $request = Flight::request();
        if (self::findProductOr404($id) === null) {
            return;
        }
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/products/' . (int)$id . '/delete' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new ProductRepository(Flight::db());
        if ($repository->softDeleteIfNoConfirmedReservations((int)$id)) {
            AuditLog::record('deleted', 'product', (int)$id, (int)$manager['id']);
            flash('success', 'Le départ a été supprimé.');
            Flight::redirect('/products' . self::querySuffix($request->query->getData()));
            exit;
        }

        if (!$repository->findActiveById((int)$id)) {
            self::notFound();
            return;
        }
        if ($repository->hasConfirmedReservations((int)$id)) {
            flash('danger', 'Suppression impossible : ce départ a une réservation confirmée.');
        } else {
            flash('danger', 'Le départ n’a pas pu être supprimé. Réessayez.');
        }
        Flight::redirect('/products/' . (int)$id . '/delete' . self::querySuffix($request->query->getData()));
        exit;
    }

    private static function findProductOr404($id)
    {
        if (!self::validId($id)) {
            self::notFound();
            return null;
        }

        $product = (new ProductRepository(Flight::db()))->findActiveById((int)$id);
        if (!$product) {
            self::notFound();
            return null;
        }

        return $product;
    }

    private static function validId($id)
    {
        return is_string($id) && ctype_digit($id) && (int)$id > 0;
    }

    private static function notFound()
    {
        Flight::response()->status(404);
        render('errors/404', array('title' => 'Page introuvable'));
    }

    private static function renderForm(array $values, array $errors, array $categories, $title, $action, $cancelUrl)
    {
        render('products/form', array(
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'categories' => $categories,
            'action' => $action,
            'cancelUrl' => $cancelUrl
        ));
    }

    private static function emptyValues()
    {
        return array('category_id' => '', 'departure_at' => '', 'price' => '', 'seats' => '');
    }

    private static function emptyErrors()
    {
        return array('category_id' => '', 'departure_at' => '', 'price' => '', 'seats' => '');
    }

    private static function formInput($request)
    {
        return array(
            'category_id' => self::requestValue($request, 'category_id'),
            'departure_at' => self::requestValue($request, 'departure_at'),
            'price' => self::requestValue($request, 'price'),
            'seats' => self::requestValue($request, 'seats')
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
            $links[$key] = '/products?' . http_build_query($params);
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
