<h1>Mot de passe oublié</h1>
<p>Indiquez l’adresse e-mail associée à votre compte.</p>

<form method="post" action="/forgot-password">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="reset-email" class="form-label">Adresse e-mail</label>
    <input id="reset-email" name="email" type="email" class="form-control" value="<?= e($email) ?>" autocomplete="email" required>
  </div>
  <button class="btn btn-primary" type="submit">Demander un lien</button>
</form>
