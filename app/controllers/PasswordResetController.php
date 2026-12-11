<?php
class PasswordResetController
{
    public static function showForgotPassword()
    {
        render('auth/forgot-password', array(
            'title' => 'Mot de passe oublié',
            'email' => ''
        ));
    }

    public static function requestReset()
    {
        $request = Flight::request();
        if (!verify_csrf_token(self::requestValue($request, 'csrf_token'))) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/forgot-password');
            exit;
        }

        $email = trim(self::requestValue($request, 'email'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $service = new PasswordResetService(
                new PasswordResetRepository(Flight::db())
            );
            $resetLink = $service->requestReset($email);
            if ($resetLink !== null) {
                $mailLog = dirname(__DIR__, 2) . '/storage/mail.log';
                $line = '[' . date('c') . '] ' . $resetLink . PHP_EOL;
                if (file_put_contents($mailLog, $line, FILE_APPEND | LOCK_EX) === false) {
                    throw new RuntimeException('Impossible d’écrire dans le journal des e-mails.');
                }
            }
        }

        flash('info', 'Si un compte actif correspond à cette adresse, un lien de réinitialisation a été envoyé.');
        Flight::redirect('/forgot-password');
        exit;
    }

    public static function showResetPassword()
    {
        $token = self::queryValue(Flight::request()->query->getData(), 'token');
        $service = new PasswordResetService(
            new PasswordResetRepository(Flight::db())
        );
        $tokenValid = $service->isValidToken($token);

        render('auth/reset-password', array(
            'title' => 'Réinitialiser le mot de passe',
            'token' => $token,
            'tokenValid' => $tokenValid,
            'error' => $tokenValid ? '' : 'Ce lien de réinitialisation est invalide ou expiré.'
        ));
    }

    public static function resetPassword()
    {
        $request = Flight::request();
        $token = self::requestValue($request, 'token');
        if (!verify_csrf_token(self::requestValue($request, 'csrf_token'))) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/reset-password?' . http_build_query(array('token' => $token)));
            exit;
        }

        $service = new PasswordResetService(
            new PasswordResetRepository(Flight::db())
        );
        $result = $service->completeReset(
            $token,
            self::requestValue($request, 'password'),
            self::requestValue($request, 'confirm_password')
        );

        if ($result['ok']) {
            AuditLog::record('password_reset', 'user', (int)$result['user_id']);
            flash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
            Flight::redirect('/login');
            exit;
        }

        $tokenValid = $service->isValidToken($token);
        render('auth/reset-password', array(
            'title' => 'Réinitialiser le mot de passe',
            'token' => $token,
            'tokenValid' => $tokenValid,
            'error' => $tokenValid ? $result['error'] : 'Ce lien de réinitialisation est invalide ou expiré.'
        ));
    }

    private static function requestValue($request, $key)
    {
        $value = isset($request->data->$key) ? $request->data->$key : '';
        return is_scalar($value) ? (string)$value : '';
    }

    private static function queryValue(array $query, $key)
    {
        return isset($query[$key]) && is_scalar($query[$key])
            ? (string)$query[$key]
            : '';
    }
}
