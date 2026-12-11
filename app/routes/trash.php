<?php
require_once __DIR__ . '/../controllers/TrashController.php';
require_once __DIR__ . '/../repositories/TrashRepository.php';

Flight::route('GET /trash', array('TrashController', 'index'));
Flight::route('POST /trash/@type/@id/restore', array('TrashController', 'restore'));
