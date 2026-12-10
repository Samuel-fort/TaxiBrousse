<?php
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../services/OrderService.php';

Flight::route('GET /orders', array('OrderController', 'createForm'));
Flight::route('POST /orders', array('OrderController', 'create'));
