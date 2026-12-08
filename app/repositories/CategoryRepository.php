<?php
class CategoryRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function countActive()
    {
        $statement = $this->pdo->query(
            'SELECT COUNT(*) FROM categories WHERE deleted_at IS NULL'
        );

        return (int)$statement->fetchColumn();
    }

    public function findActivePage($limit, $offset)
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, origin, destination
             FROM categories
             WHERE deleted_at IS NULL
             ORDER BY name COLLATE NOCASE ASC, id ASC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findActiveWithProducts($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                c.id AS category_id,
                c.name,
                c.origin,
                c.destination,
                p.id AS product_id,
                p.departure_at,
                p.price,
                p.seats
             FROM categories c
             LEFT JOIN products p
                ON p.category_id = c.id
                AND p.deleted_at IS NULL
             WHERE c.id = :id
                AND c.deleted_at IS NULL
             ORDER BY p.departure_at ASC, p.id ASC'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetchAll();
    }

    public function findActiveById($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, origin, destination
             FROM categories
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->fetch();
    }

    public function nameExists($name, $excludeId = null)
    {
        if ($excludeId === null) {
            $statement = $this->pdo->prepare(
                'SELECT 1 FROM categories WHERE name = :name LIMIT 1'
            );
            $statement->bindValue(':name', (string)$name, PDO::PARAM_STR);
        } else {
            $statement = $this->pdo->prepare(
                'SELECT 1
                 FROM categories
                 WHERE name = :name AND id != :exclude_id
                 LIMIT 1'
            );
            $statement->bindValue(':name', (string)$name, PDO::PARAM_STR);
            $statement->bindValue(':exclude_id', (int)$excludeId, PDO::PARAM_INT);
        }
        $statement->execute();

        return (bool)$statement->fetchColumn();
    }

    public function create(array $values)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO categories (name, origin, destination)
             VALUES (:name, :origin, :destination)'
        );
        $statement->execute(array(
            ':name' => $values['name'],
            ':origin' => $values['origin'],
            ':destination' => $values['destination']
        ));

        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, array $values)
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories
             SET name = :name, origin = :origin, destination = :destination
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(array(
            ':name' => $values['name'],
            ':origin' => $values['origin'],
            ':destination' => $values['destination'],
            ':id' => (int)$id
        ));

        return $statement->rowCount() > 0;
    }

    public function hasActiveProducts($id)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM products
             WHERE category_id = :category_id AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute(array(':category_id' => (int)$id));

        return (bool)$statement->fetchColumn();
    }

    public function softDeleteIfNoActiveProducts($id)
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id
                AND deleted_at IS NULL
                AND NOT EXISTS (
                    SELECT 1
                    FROM products
                    WHERE products.category_id = categories.id
                        AND products.deleted_at IS NULL
                )'
        );
        $statement->execute(array(':id' => (int)$id));

        return $statement->rowCount() > 0;
    }
}
