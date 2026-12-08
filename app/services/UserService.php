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
}
