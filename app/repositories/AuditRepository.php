<?php
class AuditRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function record($userId, $action, $entity, $entityId)
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id)
             VALUES (:user_id, :action, :entity, :entity_id)'
        );
        $statement->bindValue(
            ':user_id',
            $userId === null ? null : (int)$userId,
            $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
        $statement->bindValue(':action', (string)$action, PDO::PARAM_STR);
        $statement->bindValue(':entity', (string)$entity, PDO::PARAM_STR);
        $statement->bindValue(':entity_id', (int)$entityId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function findRecent($limit = 100)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                a.action,
                a.entity,
                a.entity_id,
                a.created_at,
                u.first_name AS actor_first_name,
                u.last_name AS actor_last_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findForEntity($entity, $entityId, $limit = 50)
    {
        $statement = $this->pdo->prepare(
            'SELECT
                a.action,
                a.entity,
                a.entity_id,
                a.created_at,
                u.first_name AS actor_first_name,
                u.last_name AS actor_last_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity = :entity AND a.entity_id = :entity_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit'
        );
        $statement->bindValue(':entity', (string)$entity, PDO::PARAM_STR);
        $statement->bindValue(':entity_id', (int)$entityId, PDO::PARAM_INT);
        $statement->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}
