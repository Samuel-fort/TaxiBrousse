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
}
