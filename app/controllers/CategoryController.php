<?php
class CategoryController
{
    public static function index()
    {
        Auth::requireRole('user');

        $request = Flight::request();
        $requestedPage = $request->query->page;
        if (!is_scalar($requestedPage) || !ctype_digit((string)$requestedPage)) {
            $requestedPage = 1;
        }

        $repository = new CategoryRepository(Flight::db());
        $queryParams = $request->query->getData();
        $queryString = http_build_query($queryParams);
        $pagination = (new PaginationService())->create(
            $repository->countActive(),
            $requestedPage,
            10,
            '/categories',
            $queryParams
        );
        $categories = $repository->findActivePage(10, $pagination['offset']);

        foreach ($categories as &$category) {
            $suffix = $queryString !== '' ? '?' . $queryString : '';
            $category['detail_url'] = '/categories/' . (int)$category['id'] . $suffix;
            if (Auth::hasRole('manager')) {
                $category['edit_url'] = '/categories/' . (int)$category['id'] . '/edit' . $suffix;
                $category['delete_url'] = '/categories/' . (int)$category['id'] . '/delete' . $suffix;
            }
        }
        unset($category);

        render('categories/index', array(
            'title' => 'Lignes',
            'categories' => $categories,
            'pagination' => $pagination,
            'canManage' => Auth::hasRole('manager'),
            'newUrl' => '/categories/new' . self::querySuffix($queryParams)
        ));
    }

    public static function show($id)
    {
        Auth::requireRole('user');
        if (!self::validId($id)) {
            self::notFound();
            return;
        }

        $rows = (new CategoryRepository(Flight::db()))->findActiveWithProducts((int)$id);
        if (empty($rows)) {
            self::notFound();
            return;
        }

        $first = $rows[0];
        $category = array(
            'id' => $first['category_id'],
            'name' => $first['name'],
            'origin' => $first['origin'],
            'destination' => $first['destination']
        );
        $products = array();
        foreach ($rows as $row) {
            if ($row['product_id'] !== null) {
                $products[] = array(
                    'id' => $row['product_id'],
                    'departure_at' => $row['departure_at'],
                    'price' => $row['price'],
                    'seats' => $row['seats']
                );
            }
        }

        $queryParams = Flight::request()->query->getData();
        $suffix = self::querySuffix($queryParams);
        render('categories/show', array(
            'title' => 'Ligne',
            'category' => $category,
            'products' => $products,
            'returnUrl' => '/categories' . $suffix,
            'canManage' => Auth::hasRole('manager'),
            'editUrl' => '/categories/' . (int)$id . '/edit' . $suffix,
            'deleteUrl' => '/categories/' . (int)$id . '/delete' . $suffix
        ));
    }

    public static function createForm()
    {
        Auth::requireRole('manager');
        $queryParams = Flight::request()->query->getData();
        self::renderForm(
            array('name' => '', 'origin' => '', 'destination' => ''),
            array('name' => '', 'origin' => '', 'destination' => ''),
            'Nouvelle ligne',
            '/categories' . self::querySuffix($queryParams),
            '/categories' . self::querySuffix($queryParams)
        );
    }

    public static function create()
    {
        Auth::requireRole('manager');
        $request = Flight::request();
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/categories/new' . self::querySuffix($request->query->getData()));
            exit;
        }

        $result = (new CategoryService(new CategoryRepository(Flight::db())))
            ->create(self::formInput($request));
        if (!$result['valid']) {
            self::renderForm(
                $result['values'],
                $result['errors'],
                'Nouvelle ligne',
                '/categories' . self::querySuffix($request->query->getData()),
                '/categories' . self::querySuffix($request->query->getData())
            );
            return;
        }

        flash('success', 'La ligne a été créée.');
        Flight::redirect('/categories' . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function edit($id)
    {
        Auth::requireRole('manager');
        $category = self::findCategoryOr404($id);
        if ($category === null) {
            return;
        }

        $queryParams = Flight::request()->query->getData();
        $listUrl = '/categories' . self::querySuffix($queryParams);
        self::renderForm(
            $category,
            array('name' => '', 'origin' => '', 'destination' => ''),
            'Modifier la ligne',
            '/categories/' . (int)$id . '/edit' . self::querySuffix($queryParams),
            $listUrl
        );
    }

    public static function update($id)
    {
        Auth::requireRole('manager');
        $request = Flight::request();
        if (self::findCategoryOr404($id) === null) {
            return;
        }
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/categories/' . (int)$id . '/edit' . self::querySuffix($request->query->getData()));
            exit;
        }

        $result = (new CategoryService(new CategoryRepository(Flight::db())))
            ->update((int)$id, self::formInput($request));
        if (!$result['valid']) {
            $suffix = self::querySuffix($request->query->getData());
            self::renderForm(
                $result['values'],
                $result['errors'],
                'Modifier la ligne',
                '/categories/' . (int)$id . '/edit' . $suffix,
                '/categories' . $suffix
            );
            return;
        }
        if (!$result['updated']) {
            self::notFound();
            return;
        }

        flash('success', 'La ligne a été modifiée.');
        Flight::redirect('/categories' . self::querySuffix($request->query->getData()));
        exit;
    }

    public static function confirmDelete($id)
    {
        Auth::requireRole('manager');
        $category = self::findCategoryOr404($id);
        if ($category === null) {
            return;
        }

        $queryParams = Flight::request()->query->getData();
        $suffix = self::querySuffix($queryParams);
        render('categories/delete', array(
            'title' => 'Supprimer une ligne',
            'category' => $category,
            'action' => '/categories/' . (int)$id . '/delete' . $suffix,
            'cancelUrl' => '/categories/' . (int)$id . $suffix
        ));
    }

    public static function delete($id)
    {
        Auth::requireRole('manager');
        $request = Flight::request();
        if (self::findCategoryOr404($id) === null) {
            return;
        }
        if (!self::verifyCsrf($request)) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/categories/' . (int)$id . '/delete' . self::querySuffix($request->query->getData()));
            exit;
        }

        $repository = new CategoryRepository(Flight::db());
        if ($repository->softDeleteIfNoActiveProducts((int)$id)) {
            flash('success', 'La ligne a été supprimée.');
            Flight::redirect('/categories' . self::querySuffix($request->query->getData()));
            exit;
        }

        if (!$repository->findActiveById((int)$id)) {
            self::notFound();
            return;
        }
        if ($repository->hasActiveProducts((int)$id)) {
            flash('danger', 'Suppression impossible : cette ligne contient encore des départs non supprimés.');
        } else {
            flash('danger', 'La ligne n’a pas pu être supprimée. Réessayez.');
        }
        Flight::redirect('/categories/' . (int)$id . '/delete' . self::querySuffix($request->query->getData()));
        exit;
    }

    private static function findCategoryOr404($id)
    {
        if (!self::validId($id)) {
            self::notFound();
            return null;
        }

        $category = (new CategoryRepository(Flight::db()))->findActiveById((int)$id);
        if (!$category) {
            self::notFound();
            return null;
        }

        return $category;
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

    private static function renderForm(array $values, array $errors, $title, $action, $cancelUrl)
    {
        render('categories/form', array(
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
            'name' => self::requestValue($request, 'name'),
            'origin' => self::requestValue($request, 'origin'),
            'destination' => self::requestValue($request, 'destination')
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
}
