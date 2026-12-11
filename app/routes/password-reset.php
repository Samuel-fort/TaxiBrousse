<?php
require_once __DIR__ . '/../controllers/PasswordResetController.php';
require_once __DIR__ . '/../repositories/PasswordResetRepository.php';
require_once __DIR__ . '/../services/PasswordResetService.php';

Flight::route('GET /forgot-password', array('PasswordResetController', 'showForgotPassword'));
Flight::route('POST /forgot-password', array('PasswordResetController', 'requestReset'));
Flight::route('GET /reset-password', array('PasswordResetController', 'showResetPassword'));
Flight::route('POST /reset-password', array('PasswordResetController', 'resetPassword'));
