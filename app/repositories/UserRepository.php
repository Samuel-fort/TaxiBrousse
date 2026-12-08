<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email) {
    $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
    $st->execute([(string)$email]);
    return (bool)$st->fetchColumn();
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
}
