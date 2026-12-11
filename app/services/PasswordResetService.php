<?php
class PasswordResetService
{
    private $repository;

    public function __construct(PasswordResetRepository $repository)
    {
        $this->repository = $repository;
    }

    public function requestReset($email)
    {
        $userId = $this->repository->findActiveUserIdByEmail($email);
        if ($userId === null) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800);
        $this->repository->createToken($userId, $tokenHash, $expiresAt);

        return 'http://localhost:8000/reset-password?' . http_build_query(array('token' => $token));
    }

    public function isValidToken($token)
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        return $this->repository->isValidToken(hash('sha256', $token));
    }

    public function completeReset($token, $password, $confirmation)
    {
        if (strlen((string)$password) < 8) {
            return array('ok' => false, 'error' => 'Le mot de passe doit contenir au moins 8 caractères.');
        }
        if ((string)$password !== (string)$confirmation) {
            return array('ok' => false, 'error' => 'Les mots de passe ne correspondent pas.');
        }
        if (!is_string($token) || $token === '') {
            return array('ok' => false, 'error' => 'Ce lien de réinitialisation est invalide ou expiré.');
        }

        $passwordHash = password_hash((string)$password, PASSWORD_DEFAULT);
        $userId = $this->repository->resetPassword(hash('sha256', $token), $passwordHash);
        if ($userId === false) {
            return array('ok' => false, 'error' => 'Ce lien de réinitialisation est invalide ou expiré.');
        }

        return array('ok' => true, 'user_id' => $userId);
    }
}
