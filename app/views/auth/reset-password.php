<h1>Réinitialiser le mot de passe</h1>

<?php if (!$tokenValid): ?>
  <p class="text-danger" role="alert"><?= e($error) ?></p>
  <p><a href="/forgot-password">Demander un nouveau lien</a></p>
<?php else: ?>
  <?php if ($error !== ''): ?><p class="text-danger" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="/reset-password">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="mb-3">
      <label for="reset-password" class="form-label">Nouveau mot de passe</label>
      <input id="reset-password" name="password" type="password" class="form-control" autocomplete="new-password" required>
    </div>
    <div class="mb-3">
      <label for="reset-confirm-password" class="form-label">Confirmer le mot de passe</label>
      <input id="reset-confirm-password" name="confirm_password" type="password" class="form-control" autocomplete="new-password" required>
    </div>
    <button class="btn btn-primary" type="submit">Enregistrer le mot de passe</button>
  </form>
<?php endif; ?>
