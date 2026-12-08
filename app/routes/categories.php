<?php
require_once __DIR__ . '/../controllers/CategoryController.php';
require_once __DIR__ . '/../repositories/CategoryRepository.php';
require_once __DIR__ . '/../services/CategoryService.php';
require_once __DIR__ . '/../services/PaginationService.php';

Flight::route('GET /categories', array('CategoryController', 'index'));
Flight::route('GET /categories/new', array('CategoryController', 'createForm'));
Flight::route('POST /categories', array('CategoryController', 'create'));
Flight::route('GET /categories/@id/edit', array('CategoryController', 'edit'));
Flight::route('POST /categories/@id/edit', array('CategoryController', 'update'));
Flight::route('GET /categories/@id/delete', array('CategoryController', 'confirmDelete'));
Flight::route('POST /categories/@id/delete', array('CategoryController', 'delete'));
Flight::route('GET /categories/@id', array('CategoryController', 'show'));
