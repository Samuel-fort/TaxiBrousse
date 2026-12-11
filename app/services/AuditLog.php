<?php
class AuditLog
{
    public static function record($action, $entity, $entityId, $userId = null)
    {
        require_once __DIR__ . '/../repositories/AuditRepository.php';
        (new AuditRepository(Flight::db()))->record($userId, $action, $entity, $entityId);
    }

    public static function history($entity, $entityId)
    {
        require_once __DIR__ . '/../repositories/AuditRepository.php';
        return (new AuditRepository(Flight::db()))->findForEntity($entity, $entityId);
    }
}
