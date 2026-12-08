<?php
class AuthController {

  public static function showRegister() {
    render('auth/register', [
      'title' => 'Inscription',
      'values' => ['last_name'=>'','first_name'=>'','email'=>'','phone'=>''],
      'errors' => [
        'last_name'=>'',
        'first_name'=>'',
        'email'=>'',
        'password'=>'',
        'confirm_password'=>'',
        'phone'=>''
      ]
    ]);
  }

  public static function validateRegisterAjax() {
    header('Content-Type: application/json; charset=utf-8');

    $req = Flight::request();
    if (!verify_csrf_token(self::requestValue($req, 'csrf_token'))) {
      http_response_code(403);
      Flight::json([
        'ok' => false,
        'errors' => ['_global' => 'La vérification de sécurité a échoué. Rechargez la page.'],
        'values' => []
      ]);
      return;
    }

    try {
      $pdo  = Flight::db();
      $repo = new UserRepository($pdo);
      $res = Validator::validateRegister(self::registrationInput($req), $repo);

      Flight::json([
        'ok' => $res['ok'],
        'errors' => $res['errors'],
        'values' => $res['values'],
      ]);
    } catch (Throwable $e) {
      log_error($e);
      http_response_code(500);
      Flight::json([
        'ok' => false,
        'errors' => ['_global' => 'Erreur serveur lors de la validation.'],
        'values' => []
      ]);
    }
  }

  public static function postRegister() {
    $req = Flight::request();
    if (!verify_csrf_token(self::requestValue($req, 'csrf_token'))) {
      flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
      Flight::redirect('/register');
      exit;
    }

    $pdo  = Flight::db();
    $repo = new UserRepository($pdo);
    $svc  = new UserService($repo);

    $input = self::registrationInput($req);
    $res = Validator::validateRegister($input, $repo);

    if ($res['ok']) {
      $svc->register($res['values'], (string)$input['password']);
      flash('success', 'Votre compte attend l’activation par un administrateur.');
      Flight::redirect('/register');
      exit;
    }

    render('auth/register', [
      'title' => 'Inscription',
      'values' => $res['values'],
      'errors' => $res['errors']
    ]);
  }

  private static function registrationInput($request) {
    return [
      'last_name' => self::requestValue($request, 'last_name'),
      'first_name' => self::requestValue($request, 'first_name'),
      'email' => self::requestValue($request, 'email'),
      'password' => self::requestValue($request, 'password'),
      'confirm_password' => self::requestValue($request, 'confirm_password'),
      'phone' => self::requestValue($request, 'phone')
    ];
  }

  private static function requestValue($request, $key) {
    return isset($request->data->$key) ? $request->data->$key : '';
  }
}
