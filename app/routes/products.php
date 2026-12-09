<?php
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../repositories/ProductRepository.php';
require_once __DIR__ . '/../services/ProductService.php';
require_once __DIR__ . '/../services/PaginationService.php';

Flight::route('GET /products', array('ProductController', 'index'));
Flight::route('GET /products/new', array('ProductController', 'createForm'));
Flight::route('POST /products', array('ProductController', 'create'));
Flight::route('GET /products/@id/edit', array('ProductController', 'edit'));
Flight::route('POST /products/@id/edit', array('ProductController', 'update'));
Flight::route('GET /products/@id/delete', array('ProductController', 'confirmDelete'));
Flight::route('POST /products/@id/delete', array('ProductController', 'delete'));
Flight::route('GET /products/@id', array('ProductController', 'show'));
