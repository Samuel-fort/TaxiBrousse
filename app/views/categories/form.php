<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>

  <div class="mb-3">
    <label for="name" class="form-label">Nom de la ligne</label>
    <input id="name" name="name" class="form-control<?= $errors['name'] !== '' ? ' is-invalid' : '' ?>" value="<?= e($values['name'] ?? '') ?>" required>
    <?php if ($errors['name'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['name']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="origin" class="form-label">Origine</label>
    <input id="origin" name="origin" class="form-control<?= $errors['origin'] !== '' ? ' is-invalid' : '' ?>" value="<?= e($values['origin'] ?? '') ?>" required>
    <?php if ($errors['origin'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['origin']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="destination" class="form-label">Destination</label>
    <input id="destination" name="destination" class="form-control<?= $errors['destination'] !== '' ? ' is-invalid' : '' ?>" value="<?= e($values['destination'] ?? '') ?>" required>
    <?php if ($errors['destination'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['destination']) ?></div>
    <?php endif; ?>
  </div>

  <button class="btn btn-primary" type="submit">Enregistrer</button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
