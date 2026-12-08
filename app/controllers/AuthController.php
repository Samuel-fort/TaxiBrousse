<?php
class AuthController {

  public static function showRegister() {
    render('auth/register', [
      'title' => 'Inscription',
      'values' => ['nom'=>'','prenom'=>'','email'=>'','telephone'=>''],
      'errors' => ['nom'=>'','prenom'=>'','email'=>'','password'=>'','confirm_password'=>'','telephone'=>'']
    ]);
  }

  public static function validateRegisterAjax() {
    header('Content-Type: application/json; charset=utf-8');

    $req = Flight::request();
    $csrfToken = isset($req->data->csrf_token) ? $req->data->csrf_token : null;
    if (!verify_csrf_token($csrfToken)) {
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

      $input = [
        'nom' => $req->data->nom,
        'prenom' => $req->data->prenom,
        'email' => $req->data->email,
        'password' => $req->data->password,
        'confirm_password' => $req->data->confirm_password,
        'telephone' => $req->data->telephone,
      ];

      $res = Validator::validateRegister($input, $repo);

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
    $csrfToken = isset($req->data->csrf_token) ? $req->data->csrf_token : null;
    if (!verify_csrf_token($csrfToken)) {
      http_response_code(403);
      echo 'La vérification de sécurité a échoué. Rechargez la page.';
      return;
    }

    $pdo  = Flight::db();
    $repo = new UserRepository($pdo);
    $svc  = new UserService($repo);

    $input = [
      'nom' => $req->data->nom,
      'prenom' => $req->data->prenom,
      'email' => $req->data->email,
      'password' => $req->data->password,
      'confirm_password' => $req->data->confirm_password,
      'telephone' => $req->data->telephone,
    ];

    $res = Validator::validateRegister($input, $repo);

    if ($res['ok']) {
      $svc->register($res['values'], (string)$input['password']);
      flash('success', 'Inscription réussie.');
      Flight::redirect('/');
      exit;
    }

    render('auth/register', [
      'title' => 'Inscription',
      'values' => $res['values'],
      'errors' => $res['errors']
    ]);
  }
}
