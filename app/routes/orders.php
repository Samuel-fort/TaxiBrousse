<?php
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../services/OrderService.php';
require_once __DIR__ . '/../services/PaginationService.php';

Flight::route('GET /orders', array('OrderController', 'index'));
Flight::route('GET /orders/new', array('OrderController', 'createForm'));
Flight::route('POST /orders', array('OrderController', 'create'));
Flight::route('GET /orders/@id/edit', array('OrderController', 'edit'));
Flight::route('POST /orders/@id/edit', array('OrderController', 'update'));
Flight::route('GET /orders/@id/cancel', array('OrderController', 'confirmCancellation'));
Flight::route('POST /orders/@id/cancel', array('OrderController', 'cancel'));
Flight::route('POST /orders/@id/payment', array('OrderController', 'updatePayment'));
Flight::route('GET /orders/@id/delete', array('OrderController', 'confirmDelete'));
Flight::route('POST /orders/@id/delete', array('OrderController', 'delete'));
Flight::route('GET /orders/@id', array('OrderController', 'show'));
