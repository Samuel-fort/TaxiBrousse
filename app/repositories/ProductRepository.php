<?php
class ProductRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function countActive()
    {
        $statement = $this->pdo->query(
            'SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL'
        );

        return (int)$statement->fetchColumn();
    }

    public function findActivePage($limit, $offset)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                p.id,
                p.category_id,
                c.name AS category_name,
                p.departure_at,
                p.price,
                p.seats,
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
             WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
             ORDER BY p.departure_at ASC, p.id ASC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':confirmed_status', 'confirmed', PDO::PARAM_STR);
        $statement->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findActiveWithReservations($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                p.id AS product_id,
                p.category_id,
                c.name AS category_name,
                p.departure_at,
                p.price,
                p.seats,
                o.id AS order_id,
                o.status AS order_status,
                o.paid AS order_paid,
                o.created_at AS order_created_at,
                cu.last_name AS customer_last_name,
                cu.first_name AS customer_first_name,
                cu.phone AS customer_phone,
                ol.quantity,
                ol.unit_price
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN order_lines ol ON ol.product_id = p.id
             LEFT JOIN orders o
                ON o.id = ol.order_id
                AND o.deleted_at IS NULL
             LEFT JOIN customers cu ON cu.id = o.customer_id
             WHERE p.id = :id
                AND p.deleted_at IS NULL
                AND c.deleted_at IS NULL
             ORDER BY o.created_at DESC, o.id DESC, ol.id ASC'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetchAll();
    }

    public function findActiveById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT id, category_id, departure_at, price, seats
             FROM products
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetch();
    }

    public function findActiveCategories()
    {
        $statement = $this->pdo->query(
            'SELECT id, name
             FROM categories
             WHERE deleted_at IS NULL
             ORDER BY name COLLATE NOCASE ASC'
        );

        return $statement->fetchAll();
    }

    public function categoryExists($categoryId)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM categories
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(':id' => (int)$categoryId));

        return (bool)$statement->fetchColumn();
    }

    public function confirmedReservedSeats($productId)
    {
        $statement = $this->pdo->prepare(
            'SELECT COALESCE(SUM(ol.quantity), 0)
             FROM order_lines ol
             INNER JOIN orders o ON o.id = ol.order_id
             WHERE ol.product_id = :product_id
                AND o.status = :status
                AND o.deleted_at IS NULL'
        );
        $statement->execute(array(
            ':product_id' => (int)$productId,
            ':status' => 'confirmed'
        ));

        return (int)$statement->fetchColumn();
    }

    public function create(array $values)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO products (category_id, departure_at, price, seats)
             VALUES (:category_id, :departure_at, :price, :seats)'
        );
        $statement->execute(array(
            ':category_id' => $values['category_id'],
            ':departure_at' => $values['departure_at'],
            ':price' => $values['price'],
            ':seats' => $values['seats']
        ));

        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, array $values)
    {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 departure_at = :departure_at,
                 price = :price,
                 seats = :seats
             WHERE id = :id
                AND deleted_at IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM order_lines ol
                    INNER JOIN orders o ON o.id = ol.order_id
                    WHERE ol.product_id = products.id
                        AND o.status = :status
                        AND o.deleted_at IS NULL
                    GROUP BY ol.product_id
                    HAVING SUM(ol.quantity) > :capacity
                )'
        );
        $statement->execute(array(
            ':category_id' => $values['category_id'],
            ':departure_at' => $values['departure_at'],
            ':price' => $values['price'],
            ':seats' => $values['seats'],
            ':id' => (int)$id,
            ':status' => 'confirmed',
            ':capacity' => $values['seats']
        ));

        if ($statement->rowCount() > 0) {
            return true;
        }

        $product = $this->findActiveById($id);
        return $product !== false
            && $this->confirmedReservedSeats($id) <= (int)$values['seats'];
    }

    public function hasConfirmedReservations($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM order_lines ol
             INNER JOIN orders o ON o.id = ol.order_id
             WHERE ol.product_id = :product_id
                AND o.status = :status
                AND o.deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(
            ':product_id' => (int)$id,
            ':status' => 'confirmed'
        ));

        return (bool)$statement->fetchColumn();
    }

    public function softDeleteIfNoConfirmedReservations($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id
                AND deleted_at IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM order_lines ol
                    INNER JOIN orders o ON o.id = ol.order_id
                    WHERE ol.product_id = products.id
                        AND o.status = :status
                        AND o.deleted_at IS NULL
                )'
        );
        $statement->execute(array(
            ':id' => (int)$id,
            ':status' => 'confirmed'
        ));

        return $statement->rowCount() > 0;
    }
}
