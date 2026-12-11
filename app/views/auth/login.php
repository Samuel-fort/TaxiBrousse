<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-4">Connexion</h1>

    <?php if (!empty($errors['_global'])): ?>
      <div class="alert alert-danger" role="alert"><?= e($errors['_global']) ?></div>
    <?php endif; ?>

    <form method="post" action="/login">
      <?= csrf_field() ?>

      <div class="mb-3">
        <label for="email" class="form-label">Adresse e-mail</label>
        <input id="email" name="email" type="email" class="form-control" value="<?= e($values['email'] ?? '') ?>" autocomplete="username" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Mot de passe</label>
        <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
      </div>

      <button class="btn btn-primary" type="submit">Se connecter</button>
    </form>
    <p class="mt-3"><a href="/forgot-password">Mot de passe oublié ?</a></p>
  </div>
</div>
