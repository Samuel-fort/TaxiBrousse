<?php
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../repositories/CustomerRepository.php';
require_once __DIR__ . '/../services/PaginationService.php';
require_once __DIR__ . '/../services/CustomerService.php';

Flight::route('GET /clients', array('CustomerController', 'index'));
Flight::route('GET /clients/new', array('CustomerController', 'createForm'));
Flight::route('POST /clients', array('CustomerController', 'create'));
Flight::route('GET /clients/@id/edit', array('CustomerController', 'edit'));
Flight::route('POST /clients/@id/edit', array('CustomerController', 'update'));
Flight::route('GET /clients/@id/delete', array('CustomerController', 'confirmDelete'));
Flight::route('POST /clients/@id/delete', array('CustomerController', 'delete'));
Flight::route('GET /clients/@id', array('CustomerController', 'show'));
