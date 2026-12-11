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

  public static function showLogin() {
    render('auth/login', [
      'title' => 'Connexion',
      'values' => ['email' => ''],
      'errors' => ['_global' => '']
    ]);
  }

  public static function postLogin() {
    $req = Flight::request();
    if (!verify_csrf_token(self::requestValue($req, 'csrf_token'))) {
      flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
      Flight::redirect('/login');
      exit;
    }

    $email = self::requestValue($req, 'email');
    $password = self::requestValue($req, 'password');
    $service = new UserService(new UserRepository(Flight::db()));
    $result = $service->authenticate($email, $password);

    if ($result['status'] === 'authenticated') {
      if (!session_regenerate_id(true)) {
        throw new RuntimeException('Impossible de renouveler la session.');
      }

      $user = $result['user'];
      $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'last_name' => $user['last_name'],
        'first_name' => $user['first_name'],
        'email' => $user['email'],
        'role' => $user['role']
      ];

      flash('success', 'Connexion réussie.');
      Flight::redirect('/');
      exit;
    }

    if ($result['status'] === 'pending') {
      $message = 'Votre compte est en attente d’activation par un administrateur.';
    } elseif ($result['status'] === 'disabled') {
      $message = 'Ce compte est désactivé. Contactez un administrateur.';
    } else {
      $message = 'Identifiants incorrects';
    }

    render('auth/login', [
      'title' => 'Connexion',
      'values' => ['email' => $email],
      'errors' => ['_global' => $message]
    ]);
  }

  public static function postLogout() {
    $req = Flight::request();
    if (!verify_csrf_token(self::requestValue($req, 'csrf_token'))) {
      flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
      Flight::redirect('/login');
      exit;
    }

    $_SESSION = array();
    if (!session_regenerate_id(true)) {
      throw new RuntimeException('Impossible de renouveler la session.');
    }

    flash('success', 'Vous êtes déconnecté.');
    Flight::redirect('/login');
    exit;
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
      $userId = $svc->register($res['values'], (string)$input['password']);
      AuditLog::record('created', 'user', (int)$userId);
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
    $value = isset($request->data->$key) ? $request->data->$key : '';
    return is_scalar($value) ? (string)$value : '';
  }
}
