<?php
class OrderRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findActiveCustomers()
    {
        $statement = $this->pdo->query(
            'SELECT id, last_name, first_name, phone
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY last_name COLLATE NOCASE ASC, first_name COLLATE NOCASE ASC, id ASC'
        );

        return $statement->fetchAll();
    }

    public function countActive($search = '', array $filters = array())
    {
        $where = $this->listConditions($search, $filters);
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             WHERE o.deleted_at IS NULL' . $where['sql']
        );
        $statement->execute($where['params']);

        return (int)$statement->fetchColumn();
    }

    public function findActivePage(
        $limit,
        $offset,
        $search = '',
        array $filters = array(),
        $sort = 'created_at',
        $direction = 'desc'
    )
    {
        $where = $this->listConditions($search, $filters);
        $sortColumns = array(
            'id' => 'o.id',
            'customer_name' => 'c.last_name COLLATE NOCASE',
            'status' => 'o.status',
            'paid' => 'o.paid',
            'created_at' => 'o.created_at'
        );
        $orderBy = isset($sortColumns[$sort]) ? $sortColumns[$sort] : $sortColumns['created_at'];
        $direction = strtolower((string)$direction) === 'asc' ? 'ASC' : 'DESC';
        $statement = $this->pdo->prepare(
            'SELECT
                o.id,
                o.status,
                o.paid,
                o.created_at,
                c.last_name AS customer_last_name,
                c.first_name AS customer_first_name,
                c.phone AS customer_phone,
                u.last_name AS user_last_name,
                u.first_name AS user_first_name
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.deleted_at IS NULL' . $where['sql'] . '
             ORDER BY ' . $orderBy . ' ' . $direction . ', o.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($where['params'] as $name => $value) {
            $statement->bindValue(
                $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $statement->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function listConditions($search, array $filters)
    {
        $conditions = array();
        $params = array();
        $search = trim((string)$search);
        if ($search !== '') {
            $conditions[] = '(CAST(o.id AS TEXT) LIKE :search_id
                OR c.last_name LIKE :search_last_name
                OR c.first_name LIKE :search_first_name
                OR c.phone LIKE :search_phone)';
            $pattern = '%' . $search . '%';
            $params[':search_id'] = $pattern;
            $params[':search_last_name'] = $pattern;
            $params[':search_first_name'] = $pattern;
            $params[':search_phone'] = $pattern;
        }

        if (isset($filters['status']) && in_array($filters['status'], array('confirmed', 'cancelled'), true)) {
            $conditions[] = 'o.status = :filter_status';
            $params[':filter_status'] = $filters['status'];
        }
        if (isset($filters['paid']) && in_array((string)$filters['paid'], array('0', '1'), true)) {
            $conditions[] = 'o.paid = :filter_paid';
            $params[':filter_paid'] = (int)$filters['paid'];
        }

        return array(
            'sql' => empty($conditions) ? '' : ' AND ' . implode(' AND ', $conditions),
            'params' => $params
        );
    }

    public function findActiveWithLines($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                o.id AS order_id,
                o.customer_id,
                o.user_id,
                o.status AS order_status,
                o.paid AS order_paid,
                o.created_at AS order_created_at,
                c.last_name AS customer_last_name,
                c.first_name AS customer_first_name,
                c.phone AS customer_phone,
                u.last_name AS user_last_name,
                u.first_name AS user_first_name,
                ol.id AS line_id,
                ol.product_id,
                ol.quantity,
                ol.unit_price,
                p.departure_at,
                p.deleted_at AS product_deleted_at,
                categories.name AS category_name
             FROM orders o
             INNER JOIN customers c ON c.id = o.customer_id
             INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             LEFT JOIN products p ON p.id = ol.product_id
             LEFT JOIN categories ON categories.id = p.category_id
             WHERE o.id = :id AND o.deleted_at IS NULL
             ORDER BY ol.id ASC'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetchAll();
    }

    public function findActiveOrder($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT id, customer_id, status, paid
             FROM orders
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetch();
    }

    public function orderHasPastOrDeletedProducts($orderId)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM order_lines ol
             LEFT JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id = :order_id
                AND (p.id IS NULL OR p.deleted_at IS NOT NULL OR p.departure_at <= CURRENT_TIMESTAMP)
             LIMIT 1'
        );
        $statement->execute(array(':order_id' => (int)$orderId));

        return (bool)$statement->fetchColumn();
    }

    public function findUpcomingProducts($excludeOrderId = null)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                p.id,
                p.departure_at,
                p.price,
                p.seats,
                c.name AS category_name,
                p.seats - COALESCE(reservations.reserved_seats, 0) AS seats_remaining
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN (
                SELECT ol.product_id, SUM(ol.quantity) AS reserved_seats
                FROM order_lines ol
                INNER JOIN orders o ON o.id = ol.order_id
                WHERE o.status = :confirmed_status
                    AND o.deleted_at IS NULL
                    AND (:exclude_order_id IS NULL OR o.id != :exclude_order_id)
                GROUP BY ol.product_id
             ) reservations ON reservations.product_id = p.id
             WHERE p.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND p.departure_at > CURRENT_TIMESTAMP
             ORDER BY p.departure_at ASC, p.id ASC'
        );
        $statement->bindValue(':confirmed_status', 'confirmed', PDO::PARAM_STR);
        $statement->bindValue(
            ':exclude_order_id',
            $excludeOrderId === null ? null : (int)$excludeOrderId,
            $excludeOrderId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findProductsForReservation(array $productIds, $excludeOrderId = null)
    {
        if (empty($productIds)) {
            return array();
        }

        $placeholders = array();
        foreach (array_values($productIds) as $index => $productId) {
            $placeholders[] = ':product_' . $index;
        }

        $statement = $this->pdo->prepare(
            'SELECT
                p.id,
                p.departure_at,
                p.price,
                p.seats,
                CASE WHEN p.departure_at > CURRENT_TIMESTAMP THEN 1 ELSE 0 END AS is_upcoming,
                p.seats - COALESCE(reservations.reserved_seats, 0) AS seats_remaining
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN (
                SELECT ol.product_id, SUM(ol.quantity) AS reserved_seats
                FROM order_lines ol
                INNER JOIN orders o ON o.id = ol.order_id
                WHERE o.status = :confirmed_status
                    AND o.deleted_at IS NULL
                    AND (:exclude_order_id IS NULL OR o.id != :exclude_order_id)
                GROUP BY ol.product_id
             ) reservations ON reservations.product_id = p.id
             WHERE p.id IN (' . implode(', ', $placeholders) . ')
                AND p.deleted_at IS NULL
                AND c.deleted_at IS NULL'
        );
        $statement->bindValue(':confirmed_status', 'confirmed', PDO::PARAM_STR);
        $statement->bindValue(
            ':exclude_order_id',
            $excludeOrderId === null ? null : (int)$excludeOrderId,
            $excludeOrderId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        foreach (array_values($productIds) as $index => $productId) {
            $statement->bindValue(':product_' . $index, (int)$productId, PDO::PARAM_INT);
        }
        $statement->execute();

        $products = array();
        foreach ($statement->fetchAll() as $product) {
            $products[(int)$product['id']] = $product;
        }

        return $products;
    }

    public function activeCustomerExists($customerId)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM customers WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute(array(':id' => (int)$customerId));

        return (bool)$statement->fetchColumn();
    }

    public function createOrder($customerId, $userId)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO orders (customer_id, user_id, status, paid)
             VALUES (:customer_id, :user_id, :status, 0)'
        );
        $statement->execute(array(
            ':customer_id' => (int)$customerId,
            ':user_id' => (int)$userId,
            ':status' => 'confirmed'
        ));

        return (int)$this->pdo->lastInsertId();
    }

    public function createOrderLine($orderId, $productId, $quantity, $unitPrice)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
             VALUES (:order_id, :product_id, :quantity, :unit_price)'
        );
        $statement->execute(array(
            ':order_id' => (int)$orderId,
            ':product_id' => (int)$productId,
            ':quantity' => (int)$quantity,
            ':unit_price' => (int)$unitPrice
        ));
    }

    public function updateOrderCustomer($orderId, $customerId)
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET customer_id = :customer_id
             WHERE id = :id AND deleted_at IS NULL AND status = :status'
        );
        $statement->execute(array(
            ':customer_id' => (int)$customerId,
            ':id' => (int)$orderId,
            ':status' => 'confirmed'
        ));
    }

    public function deleteOrderLines($orderId)
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM order_lines WHERE order_id = :order_id'
        );
        $statement->execute(array(':order_id' => (int)$orderId));
    }

    public function updatePayment($orderId, $paid)
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET paid = :paid
             WHERE id = :id AND deleted_at IS NULL AND status = :status'
        );
        $statement->execute(array(
            ':paid' => (int)$paid,
            ':id' => (int)$orderId,
            ':status' => 'confirmed'
        ));

        return $statement->rowCount() > 0;
    }

    public function cancel($orderId)
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET status = :cancelled
             WHERE id = :id AND deleted_at IS NULL AND status = :confirmed'
        );
        $statement->execute(array(
            ':cancelled' => 'cancelled',
            ':id' => (int)$orderId,
            ':confirmed' => 'confirmed'
        ));

        return $statement->rowCount() > 0;
    }

    public function softDelete($orderId)
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(array(':id' => (int)$orderId));

        return $statement->rowCount() > 0;
    }
}
