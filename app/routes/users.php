<?php
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../repositories/UserRepository.php';

Flight::route('GET /users', array('UserController', 'index'));
Flight::route('POST /users/status', array('UserController', 'updateStatus'));
Flight::route('POST /users/role', array('UserController', 'updateRole'));
