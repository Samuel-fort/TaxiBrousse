<?php
require_once __DIR__ . '/../controllers/AuditController.php';
require_once __DIR__ . '/../repositories/AuditRepository.php';

Flight::route('GET /audit', array('AuditController', 'index'));
