<?php
class PasswordResetRepository
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findActiveUserIdByEmail($email)
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM users WHERE email = :email AND status = :status LIMIT 1'
        );
        $statement->execute(array(
            ':email' => (string)$email,
            ':status' => 'active'
        ));
        $userId = $statement->fetchColumn();

        return $userId === false ? null : (int)$userId;
    }

    public function createToken($userId, $tokenHash, $expiresAt)
    {
        $this->pdo->beginTransaction();
        try {
            $delete = $this->pdo->prepare(
                'DELETE FROM password_reset_tokens
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $delete->execute(array(':user_id' => (int)$userId));

            $insert = $this->pdo->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                 VALUES (:user_id, :token_hash, :expires_at)'
            );
            $insert->execute(array(
                ':user_id' => (int)$userId,
                ':token_hash' => (string)$tokenHash,
                ':expires_at' => (string)$expiresAt
            ));
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function isValidToken($tokenHash)
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM password_reset_tokens t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash
                AND t.used_at IS NULL
                AND t.expires_at > CURRENT_TIMESTAMP
                AND u.status = :status
             LIMIT 1'
        );
        $statement->execute(array(
            ':token_hash' => (string)$tokenHash,
            ':status' => 'active'
        ));

        return (bool)$statement->fetchColumn();
    }

    public function resetPassword($tokenHash, $passwordHash)
    {
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                'SELECT t.user_id
                 FROM password_reset_tokens t
                 INNER JOIN users u ON u.id = t.user_id
                 WHERE t.token_hash = :token_hash
                    AND t.used_at IS NULL
                    AND t.expires_at > CURRENT_TIMESTAMP
                    AND u.status = :status
                 LIMIT 1'
            );
            $find->execute(array(
                ':token_hash' => (string)$tokenHash,
                ':status' => 'active'
            ));
            $userId = $find->fetchColumn();
            if ($userId === false) {
                $this->pdo->rollBack();
                return false;
            }

            $updateUser = $this->pdo->prepare(
                'UPDATE users SET password_hash = :password_hash WHERE id = :user_id'
            );
            $updateUser->execute(array(
                ':password_hash' => (string)$passwordHash,
                ':user_id' => (int)$userId
            ));

            $consume = $this->pdo->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE token_hash = :token_hash
                    AND used_at IS NULL
                    AND expires_at > CURRENT_TIMESTAMP'
            );
            $consume->execute(array(':token_hash' => (string)$tokenHash));
            if ($updateUser->rowCount() !== 1 || $consume->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->commit();
            return (int)$userId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
