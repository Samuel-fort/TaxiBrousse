<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email, $excludeId = null) {
    if ($excludeId === null) {
      $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");
      $st->execute([(string)$email]);
    } else {
      $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email = ? AND id != ? LIMIT 1");
      $st->execute([(string)$email, (int)$excludeId]);
    }
    return (bool)$st->fetchColumn();
  }

  public function findProfileById($id) {
    $st = $this->pdo->prepare("
      SELECT id, last_name, first_name, email, password_hash, phone, role
      FROM users
      WHERE id = ?
      LIMIT 1
    ");
    $st->execute([(int)$id]);
    return $st->fetch();
  }

  public function updateProfile($id, array $values, $passwordHash = null) {
    if ($passwordHash === null) {
      $st = $this->pdo->prepare("
        UPDATE users
        SET last_name = ?, first_name = ?, phone = ?, email = ?
        WHERE id = ?
      ");
      $st->execute([
        $values['last_name'],
        $values['first_name'],
        $values['phone'],
        $values['email'],
        (int)$id
      ]);
      return;
    }

    $st = $this->pdo->prepare("
      UPDATE users
      SET last_name = ?, first_name = ?, phone = ?, email = ?, password_hash = ?
      WHERE id = ?
    ");
    $st->execute([
      $values['last_name'],
      $values['first_name'],
      $values['phone'],
      $values['email'],
      (string)$passwordHash,
      (int)$id
    ]);
  }

  public function findByEmail($email) {
    $st = $this->pdo->prepare("
      SELECT id, last_name, first_name, email, password_hash, role, status
      FROM users
      WHERE email = ?
      LIMIT 1
    ");
    $st->execute([(string)$email]);
    return $st->fetch();
  }

  public function isLoginLocked($email) {
    $st = $this->pdo->prepare("
      SELECT 1
      FROM login_attempts
      WHERE email = ? AND locked_until > CURRENT_TIMESTAMP
      LIMIT 1
    ");
    $st->execute([(string)$email]);
    return (bool)$st->fetchColumn();
  }

  public function recordFailedLogin($email) {
    $st = $this->pdo->prepare("
      INSERT INTO login_attempts (email, failed_attempts, locked_until)
      VALUES (?, 1, NULL)
      ON CONFLICT(email) DO UPDATE SET
        failed_attempts = CASE
          WHEN login_attempts.locked_until IS NOT NULL
            AND login_attempts.locked_until <= CURRENT_TIMESTAMP THEN 1
          ELSE login_attempts.failed_attempts + 1
        END,
        locked_until = CASE
          WHEN login_attempts.locked_until > CURRENT_TIMESTAMP
            THEN login_attempts.locked_until
          WHEN login_attempts.locked_until IS NOT NULL
            AND login_attempts.locked_until <= CURRENT_TIMESTAMP THEN NULL
          WHEN login_attempts.failed_attempts + 1 >= 5
            THEN datetime('now', '+15 minutes')
          ELSE NULL
        END,
        updated_at = CURRENT_TIMESTAMP
    ");
    $st->execute([(string)$email]);
  }

  public function clearLoginAttempts($email) {
    $st = $this->pdo->prepare("DELETE FROM login_attempts WHERE email = ?");
    $st->execute([(string)$email]);
  }

  public function create($lastName, $firstName, $email, $hash, $phone) {
    $st = $this->pdo->prepare("
      INSERT INTO users(
        last_name, first_name, email, password_hash, phone, role, status
      )
      VALUES(?,?,?,?,?,'user','pending')
    ");
    $st->execute([
      (string)$lastName,
      (string)$firstName,
      (string)$email,
      (string)$hash,
      (string)$phone
    ]);
    return $this->pdo->lastInsertId();
  }

  public function findAll() {
    $st = $this->pdo->query("
      SELECT id, last_name, first_name, email, phone, role, status, created_at
      FROM users
      ORDER BY created_at DESC, id DESC
    ");
    return $st->fetchAll();
  }

  public function updateStatus($id, $status) {
    $st = $this->pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
    $st->execute([(string)$status, (int)$id]);
    return $st->rowCount() > 0;
  }

  public function updateRole($id, $role) {
    $st = $this->pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $st->execute([(string)$role, (int)$id]);
    return $st->rowCount() > 0;
  }
}
