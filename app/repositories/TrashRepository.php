<?php
class TrashRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findDeleted()
    {
        $items = array();
        $queries = array(
            array(
                'SELECT id, last_name || " " || first_name AS label, deleted_at
                 FROM customers WHERE deleted_at IS NOT NULL',
                'customer',
                'Passager'
            ),
            array(
                'SELECT id, name AS label, deleted_at
                 FROM categories WHERE deleted_at IS NOT NULL',
                'category',
                'Ligne'
            ),
            array(
                'SELECT p.id, c.name || " - " || p.departure_at AS label, p.deleted_at
                 FROM products p
                 INNER JOIN categories c ON c.id = p.category_id
                 WHERE p.deleted_at IS NOT NULL',
                'product',
                'Départ'
            ),
            array(
                'SELECT o.id,
                    c.first_name || " " || c.last_name || " (réservation " || o.id || ")" AS label,
                    o.deleted_at
                 FROM orders o
                 INNER JOIN customers c ON c.id = o.customer_id
                 WHERE o.deleted_at IS NOT NULL',
                'order',
                'Réservation'
            )
        );

        foreach ($queries as $query) {
            $statement = $this->pdo->query($query[0]);
            foreach ($statement->fetchAll() as $row) {
                $items[] = array(
                    'type' => $query[1],
                    'type_label' => $query[2],
                    'id' => (int)$row['id'],
                    'label' => $row['label'],
                    'deleted_at' => $row['deleted_at']
                );
            }
        }

        usort($items, function ($left, $right) {
            return strcmp($right['deleted_at'], $left['deleted_at']);
        });

        return $items;
    }

    public function restore($type, $id)
    {
        $methods = array(
            'customer' => 'restoreCustomer',
            'category' => 'restoreCategory',
            'product' => 'restoreProduct',
            'order' => 'restoreOrder'
        );
        if (!isset($methods[$type])) {
            return false;
        }

        return $this->{$methods[$type]}($id);
    }

    private function restoreCustomer($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
             SET deleted_at = NULL
             WHERE id = :id
                AND deleted_at IS NOT NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM customers active
                    WHERE active.phone = customers.phone
                        AND active.deleted_at IS NULL
                )'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->rowCount() > 0;
    }

    private function restoreCategory($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories
             SET deleted_at = NULL
             WHERE id = :id
                AND deleted_at IS NOT NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM categories active
                    WHERE active.name = categories.name
                        AND active.deleted_at IS NULL
                )'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->rowCount() > 0;
    }

    private function restoreProduct($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET deleted_at = NULL
             WHERE id = :id
                AND deleted_at IS NOT NULL
                AND EXISTS (
                    SELECT 1 FROM categories c
                    WHERE c.id = products.category_id AND c.deleted_at IS NULL
                )
                AND products.seats >= COALESCE((
                    SELECT SUM(ol.quantity)
                    FROM order_lines ol
                    INNER JOIN orders o ON o.id = ol.order_id
                    WHERE ol.product_id = products.id
                        AND o.status = :confirmed_status
                        AND o.deleted_at IS NULL
                ), 0)'
        );
        $statement->execute(array(
            ':id' => (int)$id,
            ':confirmed_status' => 'confirmed'
        ));

        return $statement->rowCount() > 0;
    }

    private function restoreOrder($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET deleted_at = NULL
             WHERE id = :id
                AND deleted_at IS NOT NULL
                AND EXISTS (
                    SELECT 1 FROM customers c
                    WHERE c.id = orders.customer_id AND c.deleted_at IS NULL
                )
                AND NOT EXISTS (
                    SELECT 1
                    FROM order_lines ol
                    LEFT JOIN products p ON p.id = ol.product_id
                    LEFT JOIN categories c ON c.id = p.category_id
                    WHERE ol.order_id = orders.id
                        AND (p.id IS NULL OR p.deleted_at IS NOT NULL OR c.deleted_at IS NOT NULL)
                )
                AND (
                    orders.status != :confirmed_status
                    OR NOT EXISTS (
                        SELECT 1
                        FROM order_lines ol
                        INNER JOIN products p ON p.id = ol.product_id
                        WHERE ol.order_id = orders.id
                            AND p.departure_at <= CURRENT_TIMESTAMP
                    )
                )
                AND (
                    orders.status != :confirmed_status
                    OR NOT EXISTS (
                        SELECT ol.product_id
                        FROM order_lines ol
                        INNER JOIN products p ON p.id = ol.product_id
                        WHERE ol.order_id = orders.id
                        GROUP BY ol.product_id, p.seats
                        HAVING SUM(ol.quantity) + COALESCE((
                            SELECT SUM(other_line.quantity)
                            FROM order_lines other_line
                            INNER JOIN orders other_order ON other_order.id = other_line.order_id
                            WHERE other_line.product_id = ol.product_id
                                AND other_order.id != orders.id
                                AND other_order.status = :confirmed_status
                                AND other_order.deleted_at IS NULL
                        ), 0) > p.seats
                    )
                )'
        );
        $statement->execute(array(
            ':id' => (int)$id,
            ':confirmed_status' => 'confirmed'
        ));

        return $statement->rowCount() > 0;
    }
}
