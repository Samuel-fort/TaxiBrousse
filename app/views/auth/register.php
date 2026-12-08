<?php function cls_invalid($errors, $field){ return ($errors[$field] ?? '') !== '' ? 'is-invalid' : ''; } ?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-4">Créer un compte</h1>
    <form id="registerForm" method="post" action="/register" novalidate>
      <?= csrf_field() ?>
      <div id="formStatus" class="alert d-none" role="status" aria-live="polite"></div>

      <div class="mb-3">
        <label for="last_name" class="form-label">Nom</label>
        <input id="last_name" name="last_name" class="form-control <?= cls_invalid($errors, 'last_name') ?>" value="<?= e($values['last_name'] ?? '') ?>">
        <div class="invalid-feedback" id="last_nameError"><?= e($errors['last_name'] ?? '') ?></div>
      </div>

      <div class="mb-3">
        <label for="first_name" class="form-label">Prénom</label>
        <input id="first_name" name="first_name" class="form-control <?= cls_invalid($errors, 'first_name') ?>" value="<?= e($values['first_name'] ?? '') ?>">
        <div class="invalid-feedback" id="first_nameError"><?= e($errors['first_name'] ?? '') ?></div>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input id="email" name="email" type="email" class="form-control <?= cls_invalid($errors, 'email') ?>" value="<?= e($values['email'] ?? '') ?>">
        <div class="invalid-feedback" id="emailError"><?= e($errors['email'] ?? '') ?></div>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Mot de passe</label>
        <input id="password" name="password" type="password" class="form-control <?= cls_invalid($errors, 'password') ?>">
        <div class="invalid-feedback" id="passwordError"><?= e($errors['password'] ?? '') ?></div>
      </div>

      <div class="mb-3">
        <label for="confirm_password" class="form-label">Confirmation du mot de passe</label>
        <input id="confirm_password" name="confirm_password" type="password" class="form-control <?= cls_invalid($errors, 'confirm_password') ?>">
        <div class="invalid-feedback" id="confirmPasswordError"><?= e($errors['confirm_password'] ?? '') ?></div>
      </div>

      <div class="mb-3">
        <label for="phone" class="form-label">Téléphone</label>
        <input id="phone" name="phone" type="tel" class="form-control <?= cls_invalid($errors, 'phone') ?>" value="<?= e($values['phone'] ?? '') ?>">
        <div class="invalid-feedback" id="phoneError"><?= e($errors['phone'] ?? '') ?></div>
      </div>

      <button id="submitButton" class="btn btn-primary w-100" type="submit" aria-busy="false">
        <span id="submitButtonText">Créer mon compte</span>
        <span id="submitSpinner" class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
      </button>
    </form>
    <script src="/js/validation-ajax.js" defer></script>
  </div>
</div>
