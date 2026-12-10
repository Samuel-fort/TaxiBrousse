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

    public function findUpcomingProducts()
    {
        $statement = $this->pdo->query(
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
                WHERE o.status = ''confirmed''
                    AND o.deleted_at IS NULL
                GROUP BY ol.product_id
             ) reservations ON reservations.product_id = p.id
             WHERE p.deleted_at IS NULL
                AND c.deleted_at IS NULL
                AND p.departure_at > CURRENT_TIMESTAMP
             ORDER BY p.departure_at ASC, p.id ASC'
        );

        return $statement->fetchAll();
    }

    public function findProductsForReservation(array $productIds)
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
                GROUP BY ol.product_id
             ) reservations ON reservations.product_id = p.id
             WHERE p.id IN (' . implode(', ', $placeholders) . ')
                AND p.deleted_at IS NULL
                AND c.deleted_at IS NULL'
        );
        $statement->bindValue(':confirmed_status', 'confirmed', PDO::PARAM_STR);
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
}
