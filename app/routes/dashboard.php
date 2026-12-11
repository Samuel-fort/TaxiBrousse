<?php
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../repositories/DashboardRepository.php';

Flight::route('GET /dashboard', array('DashboardController', 'index'));
