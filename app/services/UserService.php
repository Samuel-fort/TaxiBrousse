<?php
class UserService {
  private $repo;
  public function __construct(UserRepository $repo) { $this->repo = $repo; }

  public function register(array $values, $plainPassword) {
    $hash = password_hash((string)$plainPassword, PASSWORD_DEFAULT);
    return $this->repo->create(
      $values['last_name'],
      $values['first_name'],
      $values['email'],
      $hash,
      $values['phone']
    );
  }

  public function authenticate($email, $plainPassword) {
    $email = trim((string)$email);
    if ($email === '' || $this->repo->isLoginLocked($email)) {
      return array('status' => 'invalid');
    }

    $user = $this->repo->findByEmail($email);
    if (!$user || !password_verify((string)$plainPassword, $user['password_hash'])) {
      $this->repo->recordFailedLogin($email);
      return array('status' => 'invalid');
    }

    $this->repo->clearLoginAttempts($email);
    if ($user['status'] !== 'active') {
      return array('status' => $user['status']);
    }

    return array('status' => 'authenticated', 'user' => $user);
  }

  public function findProfile($id) {
    return $this->repo->findProfileById($id);
  }

  public function updateProfile($id, array $input) {
    $user = $this->repo->findProfileById($id);
    if (!$user) {
      return array(
        'ok' => false,
        'errors' => array('_global' => 'Le compte est introuvable.')
      );
    }

    $input['current_email'] = $user['email'];
    $result = Validator::validateProfile($input, $this->repo, $id);
    if (!$result['ok']) {
      return $result;
    }

    $changesCredentials = $result['values']['email'] !== $user['email']
      || (string)$input['new_password'] !== '';
    if ($changesCredentials && !password_verify((string)$input['current_password'], $user['password_hash'])) {
      $result['ok'] = false;
      $result['errors']['current_password'] = 'Le mot de passe actuel est incorrect.';
      return $result;
    }

    $passwordHash = (string)$input['new_password'] === ''
      ? null
      : password_hash((string)$input['new_password'], PASSWORD_DEFAULT);
    $this->repo->updateProfile($id, $result['values'], $passwordHash);

    return array('ok' => true, 'values' => $result['values']);
  }
}
