<h1>Profil</h1>

<form method="post" action="/profile">
  <?= csrf_field() ?>

  <div class="mb-3">
    <label for="profile-last-name" class="form-label">Nom</label>
    <input id="profile-last-name" name="last_name" class="form-control" value="<?= e($values['last_name']) ?>" required>
    <?php if (!empty($errors['last_name'])): ?><p class="text-danger" role="alert"><?= e($errors['last_name']) ?></p><?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="profile-first-name" class="form-label">Prénom</label>
    <input id="profile-first-name" name="first_name" class="form-control" value="<?= e($values['first_name']) ?>" required>
    <?php if (!empty($errors['first_name'])): ?><p class="text-danger" role="alert"><?= e($errors['first_name']) ?></p><?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="profile-phone" class="form-label">Téléphone</label>
    <input id="profile-phone" name="phone" class="form-control" inputmode="numeric" value="<?= e($values['phone']) ?>" required>
    <?php if (!empty($errors['phone'])): ?><p class="text-danger" role="alert"><?= e($errors['phone']) ?></p><?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="profile-email" class="form-label">Adresse e-mail</label>
    <input id="profile-email" name="email" type="email" class="form-control" value="<?= e($values['email']) ?>" required>
    <?php if (!empty($errors['email'])): ?><p class="text-danger" role="alert"><?= e($errors['email']) ?></p><?php endif; ?>
  </div>

  <h2>Changer le mot de passe</h2>
  <div class="mb-3">
    <label for="profile-current-password" class="form-label">Mot de passe actuel</label>
    <input id="profile-current-password" name="current_password" type="password" class="form-control" autocomplete="current-password">
    <div class="form-text">Obligatoire pour modifier l’adresse e-mail ou le mot de passe.</div>
    <?php if (!empty($errors['current_password'])): ?><p class="text-danger" role="alert"><?= e($errors['current_password']) ?></p><?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="profile-new-password" class="form-label">Nouveau mot de passe</label>
    <input id="profile-new-password" name="new_password" type="password" class="form-control" autocomplete="new-password">
    <?php if (!empty($errors['new_password'])): ?><p class="text-danger" role="alert"><?= e($errors['new_password']) ?></p><?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="profile-confirm-password" class="form-label">Confirmer le nouveau mot de passe</label>
    <input id="profile-confirm-password" name="confirm_password" type="password" class="form-control" autocomplete="new-password">
    <?php if (!empty($errors['confirm_password'])): ?><p class="text-danger" role="alert"><?= e($errors['confirm_password']) ?></p><?php endif; ?>
  </div>

  <div class="mb-3">
    <span class="form-label">Rôle</span>
    <p><?= e($profile['role'] === 'admin' ? 'Administrateur' : ($profile['role'] === 'manager' ? 'Gestionnaire' : 'Utilisateur')) ?></p>
  </div>

  <button class="btn btn-primary" type="submit">Enregistrer les modifications</button>
</form>

<?php require __DIR__ . '/../partials/audit-history.php'; ?>
