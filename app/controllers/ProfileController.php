<?php
class ProfileController
{
    public static function show()
    {
        $user = Auth::requireRole('user');
        $service = new UserService(new UserRepository(Flight::db()));
        $profile = $service->findProfile((int)$user['id']);
        if (!$profile) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        unset($profile['password_hash']);
        render('profile/index', array(
            'title' => 'Profil',
            'profile' => $profile,
            'errors' => array(),
            'values' => self::profileValues($profile),
            'history' => AuditLog::history('user', (int)$user['id'])
        ));
    }

    public static function update()
    {
        $user = Auth::requireRole('user');
        $request = Flight::request();
        if (!verify_csrf_token(self::requestValue($request, 'csrf_token'))) {
            flash('danger', 'La vérification de sécurité a échoué. Rechargez la page puis réessayez.');
            Flight::redirect('/profile');
            exit;
        }

        $service = new UserService(new UserRepository(Flight::db()));
        $profile = $service->findProfile((int)$user['id']);
        if (!$profile) {
            http_response_code(404);
            render('errors/404', array('title' => 'Page introuvable'));
            return;
        }

        $profileView = $profile;
        unset($profileView['password_hash']);
        $input = array(
            'last_name' => self::requestValue($request, 'last_name'),
            'first_name' => self::requestValue($request, 'first_name'),
            'phone' => self::requestValue($request, 'phone'),
            'email' => self::requestValue($request, 'email'),
            'current_password' => self::requestValue($request, 'current_password'),
            'new_password' => self::requestValue($request, 'new_password'),
            'confirm_password' => self::requestValue($request, 'confirm_password')
        );
        $result = $service->updateProfile((int)$user['id'], $input);

        if ($result['ok']) {
            AuditLog::record('updated', 'user', (int)$user['id'], (int)$user['id']);
            flash('success', 'Votre profil a été mis à jour.');
            Flight::redirect('/profile');
            exit;
        }

        render('profile/index', array(
            'title' => 'Profil',
            'profile' => $profileView,
            'errors' => $result['errors'],
            'values' => array_merge(self::profileValues($profile), $result['values']),
            'history' => AuditLog::history('user', (int)$user['id'])
        ));
    }

    private static function profileValues(array $profile)
    {
        return array(
            'last_name' => $profile['last_name'],
            'first_name' => $profile['first_name'],
            'phone' => $profile['phone'],
            'email' => $profile['email']
        );
    }

    private static function requestValue($request, $key)
    {
        $value = isset($request->data->$key) ? $request->data->$key : '';
        return is_scalar($value) ? (string)$value : '';
    }
}
