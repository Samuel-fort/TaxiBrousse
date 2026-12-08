<?php
class CustomerRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function countActive()
    {
        $statement = $this->pdo->query(
            'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL'
        );

        return (int)$statement->fetchColumn();
    }

    public function findActivePage($limit, $offset)
    {
        $statement = $this->pdo->prepare(
            'SELECT id, last_name, first_name, phone, cin, created_at
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY last_name COLLATE NOCASE ASC, first_name COLLATE NOCASE ASC, id ASC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findActiveWithOrders($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                c.id AS customer_id,
                c.last_name,
                c.first_name,
                c.phone,
                c.cin,
                c.created_at AS customer_created_at,
                o.id AS order_id,
                o.status AS order_status,
                o.paid AS order_paid,
                o.created_at AS order_created_at
             FROM customers c
             LEFT JOIN orders o
                ON o.customer_id = c.id
                AND o.deleted_at IS NULL
             WHERE c.id = :id
                AND c.deleted_at IS NULL
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetchAll();
    }

    public function findActiveById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT id, last_name, first_name, phone, cin
             FROM customers
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetch();
    }

    public function phoneExists($phone, $excludeId = null)
    {
        if ($excludeId === null) {
            $statement = $this->pdo->prepare(
                'SELECT 1 FROM customers WHERE phone = :phone LIMIT 1'
            );
            $statement->bindValue(':phone', (string)$phone, PDO::PARAM_STR);
        } else {
            $statement = $this->pdo->prepare(
                'SELECT 1
                 FROM customers
                 WHERE phone = :phone AND id != :exclude_id
                 LIMIT 1'
            );
            $statement->bindValue(':phone', (string)$phone, PDO::PARAM_STR);
            $statement->bindValue(':exclude_id', (int)$excludeId, PDO::PARAM_INT);
        }
        $statement->execute();

        return (bool)$statement->fetchColumn();
    }

    public function create(array $values)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO customers (last_name, first_name, phone, cin)
             VALUES (:last_name, :first_name, :phone, :cin)'
        );
        $statement->execute(array(
            ':last_name' => $values['last_name'],
            ':first_name' => $values['first_name'],
            ':phone' => $values['phone'],
            ':cin' => $values['cin'] === '' ? null : $values['cin']
        ));

        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, array $values)
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
             SET last_name = :last_name,
                 first_name = :first_name,
                 phone = :phone,
                 cin = :cin
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(array(
            ':last_name' => $values['last_name'],
            ':first_name' => $values['first_name'],
            ':phone' => $values['phone'],
            ':cin' => $values['cin'] === '' ? null : $values['cin'],
            ':id' => (int)$id
        ));

        return $statement->rowCount() > 0;
    }

    public function hasUpcomingConfirmedOrders($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM orders o
             INNER JOIN order_lines ol ON ol.order_id = o.id
             INNER JOIN products p ON p.id = ol.product_id
             WHERE o.customer_id = :customer_id
                AND o.status = :status
                AND o.deleted_at IS NULL
                AND p.departure_at > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        $statement->execute(array(
            ':customer_id' => (int)$id,
            ':status' => 'confirmed'
        ));

        return (bool)$statement->fetchColumn();
    }

    public function softDeleteIfNoUpcomingConfirmedOrders($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id
                AND deleted_at IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM orders o
                    INNER JOIN order_lines ol ON ol.order_id = o.id
                    INNER JOIN products p ON p.id = ol.product_id
                    WHERE o.customer_id = customers.id
                        AND o.status = :status
                        AND o.deleted_at IS NULL
                        AND p.departure_at > CURRENT_TIMESTAMP
                )'
        );
        $statement->execute(array(
            ':id' => (int)$id,
            ':status' => 'confirmed'
        ));

        return $statement->rowCount() > 0;
    }
}
