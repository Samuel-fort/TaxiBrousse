<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email) {
    $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
    $st->execute([(string)$email]);
    return (bool)$st->fetchColumn();
  }

  public function create($nom, $prenom, $email, $hash, $telephone) {
    $st = $this->pdo->prepare("
      INSERT INTO users(nom, prenom, email, password_hash, telephone)
      VALUES(?,?,?,?,?)
    ");
    $st->execute([(string)$nom, (string)$prenom, (string)$email, (string)$hash, (string)$telephone]);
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
  }

  public function updateRole($id, $role) {
    $st = $this->pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $st->execute([(string)$role, (int)$id]);
  }
}
