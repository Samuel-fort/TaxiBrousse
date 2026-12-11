<?php
class AuditController
{
    public static function index()
    {
        Auth::requireRole('admin');

        render('audit/index', array(
            'title' => 'Journal des actions',
            'logs' => (new AuditRepository(Flight::db()))->findRecent()
        ));
    }
}
