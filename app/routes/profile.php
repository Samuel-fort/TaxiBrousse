<?php
require_once __DIR__ . '/../controllers/ProfileController.php';
require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/Validator.php';

Flight::route('GET /profile', array('ProfileController', 'show'));
Flight::route('POST /profile', array('ProfileController', 'update'));
