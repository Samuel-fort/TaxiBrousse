<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>

  <div class="mb-3">
    <label for="category_id" class="form-label">Ligne</label>
    <select id="category_id" name="category_id" class="form-select<?= $errors['category_id'] !== '' ? ' is-invalid' : '' ?>" required>
      <option value="">Choisir une ligne</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= e($category['id']) ?>"<?= (string)($values['category_id'] ?? '') === (string)$category['id'] ? ' selected' : '' ?>>
          <?= e($category['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if ($errors['category_id'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="departure_at" class="form-label">Date et heure de départ</label>
    <input id="departure_at" name="departure_at" type="datetime-local" class="form-control<?= $errors['departure_at'] !== '' ? ' is-invalid' : '' ?>" value="<?= e($values['departure_at'] ?? '') ?>" required>
    <?php if ($errors['departure_at'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['departure_at']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="price" class="form-label">Prix en ariary</label>
    <input id="price" name="price" type="number" min="0" step="1" class="form-control<?= $errors['price'] !== '' ? ' is-invalid' : '' ?>" value="<?= e($values['price'] ?? '') ?>" required>
    <?php if ($errors['price'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['price']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="seats" class="form-label">Nombre de places</label>
    <input id="seats" name="seats" type="number" min="1" step="1" class="form-control<?= $errors['seats'] !== '' ? ' is-invalid' : '' ?>" value="<?= e($values['seats'] ?? '') ?>" required>
    <?php if ($errors['seats'] !== ''): ?>
      <div class="invalid-feedback"><?= e($errors['seats']) ?></div>
    <?php endif; ?>
  </div>

  <button class="btn btn-primary" type="submit">Enregistrer</button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
