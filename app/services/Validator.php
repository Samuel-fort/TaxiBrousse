<?php
class Validator {

  public static function normalizePhone($phone) {
    return preg_replace('/\s+/', '', trim((string)$phone));
  }

  public static function validateRegister(array $input, UserRepository $repo = null) {
    $errors = [
      'last_name' => '',
      'first_name' => '',
      'email' => '',
      'password' => '',
      'confirm_password' => '',
      'phone' => ''
    ];

    $values = [
      'last_name' => trim((string)($input['last_name'] ?? '')),
      'first_name' => trim((string)($input['first_name'] ?? '')),
      'email' => trim((string)($input['email'] ?? '')),
      'phone' => self::normalizePhone($input['phone'] ?? ''),
    ];

    $password = (string)($input['password'] ?? '');
    $confirm  = (string)($input['confirm_password'] ?? '');

    if (mb_strlen($values['last_name']) < 2) {
      $errors['last_name'] = 'Le nom doit contenir au moins 2 caractères.';
    }
    if (mb_strlen($values['first_name']) < 2) {
      $errors['first_name'] = 'Le prénom doit contenir au moins 2 caractères.';
    }

    if ($values['email'] === '') {
      $errors['email'] = 'L’adresse e-mail est obligatoire.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'L’adresse e-mail n’est pas valide.';
    }

    if (strlen($password) < 8) {
      $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }

    if (strlen($confirm) < 8) {
      $errors['confirm_password'] = 'Veuillez confirmer le mot de passe.';
    } elseif ($password !== $confirm) {
      $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
      if ($errors['password'] === '') {
        $errors['password'] = 'Vérifiez le mot de passe et sa confirmation.';
      }
    }

    $phone = $values['phone'];
    if (strlen($phone) < 8 || strlen($phone) > 15) {
      $errors['phone'] = 'Le téléphone doit contenir entre 8 et 15 chiffres.';
    } elseif (!preg_match('/^[0-9]+$/', $phone)) {
      $errors['phone'] = 'Le téléphone ne doit contenir que des chiffres.';
    }

    if ($repo && $errors['email'] === '' && $repo->emailExists($values['email'])) {
      $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
    }

    $ok = true;
    foreach ($errors as $message) {
      if ($message !== '') {
        $ok = false;
        break;
      }
    }

    return ['ok' => $ok, 'errors' => $errors, 'values' => $values];
  }

  public static function validateProfile(array $input, UserRepository $repo, $userId) {
    $values = [
      'last_name' => trim((string)($input['last_name'] ?? '')),
      'first_name' => trim((string)($input['first_name'] ?? '')),
      'email' => trim((string)($input['email'] ?? '')),
      'phone' => self::normalizePhone($input['phone'] ?? '')
    ];
    $newPassword = (string)($input['new_password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');
    $changesCredentials = $values['email'] !== (string)($input['current_email'] ?? '')
      || $newPassword !== '';
    $errors = [
      'last_name' => '',
      'first_name' => '',
      'email' => '',
      'phone' => '',
      'current_password' => '',
      'new_password' => '',
      'confirm_password' => ''
    ];

    if (mb_strlen($values['last_name']) < 2) {
      $errors['last_name'] = 'Le nom doit contenir au moins 2 caractères.';
    }
    if (mb_strlen($values['first_name']) < 2) {
      $errors['first_name'] = 'Le prénom doit contenir au moins 2 caractères.';
    }
    if ($values['email'] === '') {
      $errors['email'] = 'L’adresse e-mail est obligatoire.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'L’adresse e-mail n’est pas valide.';
    } elseif ($values['email'] !== (string)($input['current_email'] ?? '')
      && $repo->emailExists($values['email'], (int)$userId)) {
      $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
    }

    $phone = $values['phone'];
    if (strlen($phone) < 8 || strlen($phone) > 15) {
      $errors['phone'] = 'Le téléphone doit contenir entre 8 et 15 chiffres.';
    } elseif (!preg_match('/^[0-9]+$/', $phone)) {
      $errors['phone'] = 'Le téléphone ne doit contenir que des chiffres.';
    }

    if ($newPassword !== '' && strlen($newPassword) < 8) {
      $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    }
    if ($newPassword !== $confirmPassword) {
      $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
    }
    if ($changesCredentials && (string)($input['current_password'] ?? '') === '') {
      $errors['current_password'] = 'Le mot de passe actuel est obligatoire pour modifier l’e-mail ou le mot de passe.';
    }

    $ok = true;
    foreach ($errors as $message) {
      if ($message !== '') {
        $ok = false;
        break;
      }
    }

    return ['ok' => $ok, 'errors' => $errors, 'values' => $values];
  }
}
