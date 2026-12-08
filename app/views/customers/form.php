<h1><?= e($title) ?></h1>

<form id="customerForm" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>

  <div class="mb-3">
    <label for="last_name" class="form-label">Nom</label>
    <input
      id="last_name"
      name="last_name"
      class="form-control<?= $errors['last_name'] !== '' ? ' is-invalid' : '' ?>"
      value="<?= e($values['last_name'] ?? '') ?>"
      required
      aria-describedby="last_name_error"
    >
    <?php if ($errors['last_name'] !== ''): ?>
      <div id="last_name_error" class="invalid-feedback"><?= e($errors['last_name']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="first_name" class="form-label">Prénom</label>
    <input
      id="first_name"
      name="first_name"
      class="form-control<?= $errors['first_name'] !== '' ? ' is-invalid' : '' ?>"
      value="<?= e($values['first_name'] ?? '') ?>"
      required
      aria-describedby="first_name_error"
    >
    <?php if ($errors['first_name'] !== ''): ?>
      <div id="first_name_error" class="invalid-feedback"><?= e($errors['first_name']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="phone" class="form-label">Téléphone</label>
    <input
      id="phone"
      name="phone"
      type="tel"
      class="form-control<?= $errors['phone'] !== '' ? ' is-invalid' : '' ?>"
      value="<?= e($values['phone'] ?? '') ?>"
      required
      aria-describedby="phone_error"
    >
    <?php if ($errors['phone'] !== ''): ?>
      <div id="phone_error" class="invalid-feedback"><?= e($errors['phone']) ?></div>
    <?php endif; ?>
  </div>

  <div class="mb-3">
    <label for="cin" class="form-label">CIN (facultative)</label>
    <input
      id="cin"
      name="cin"
      inputmode="numeric"
      class="form-control<?= $errors['cin'] !== '' ? ' is-invalid' : '' ?>"
      value="<?= e($values['cin'] ?? '') ?>"
      aria-describedby="cin_error"
    >
    <?php if ($errors['cin'] !== ''): ?>
      <div id="cin_error" class="invalid-feedback"><?= e($errors['cin']) ?></div>
    <?php endif; ?>
  </div>

  <button id="customerSubmit" class="btn btn-primary" type="submit" aria-busy="false">
    <span id="customerSubmitText">Enregistrer</span>
    <span id="customerSubmitSpinner" class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
  </button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
<script src="/js/customer-form.js" defer></script>
