<?php
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../repositories/CustomerRepository.php';
require_once __DIR__ . '/../services/PaginationService.php';

Flight::route('GET /clients', array('CustomerController', 'index'));
Flight::route('GET /clients/@id', array('CustomerController', 'show'));
