<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>

  <?php if (!empty($errors['order'])): ?>
    <p class="text-danger" role="alert"><?= e($errors['order']) ?></p>
  <?php endif; ?>

  <div class="mb-3">
    <label for="customer_id" class="form-label">Passager</label>
    <select id="customer_id" name="customer_id" class="form-select<?= !empty($errors['customer_id']) ? ' is-invalid' : '' ?>" required>
      <option value="">Choisir un passager</option>
      <?php foreach ($customers as $customer): ?>
        <option value="<?= e($customer['id']) ?>"<?= (string)($values['customer_id'] ?? '') === (string)$customer['id'] ? ' selected' : '' ?>>
          <?= e($customer['last_name'] . ' ' . $customer['first_name'] . ' — ' . $customer['phone']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['customer_id'])): ?>
      <div class="invalid-feedback"><?= e($errors['customer_id']) ?></div>
    <?php endif; ?>
    <?php if (empty($customers)): ?>
      <p>Aucun passager disponible. Ajoutez un passager avant de créer une réservation.</p>
    <?php endif; ?>
  </div>

  <h2 class="h4">Départs à venir</h2>
  <?php if (!empty($errors['departures'])): ?>
    <p class="text-danger" role="alert"><?= e($errors['departures']) ?></p>
  <?php endif; ?>
  <?php if (empty($products)): ?>
    <p>Aucun départ à venir n’est disponible.</p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr>
          <th>Ligne</th>
          <th>Date de départ</th>
          <th>Prix (ariary)</th>
          <th>Places restantes</th>
          <th>Places à réserver</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $product): ?>
          <?php
          $productId = (int)$product['id'];
          $errorKey = 'product_' . $productId;
          $remaining = (int)$product['seats_remaining'];
          ?>
          <tr>
            <td><?= e($product['category_name']) ?></td>
            <td><?= e($product['departure_at']) ?></td>
            <td><?= e($product['price']) ?></td>
            <td><?= $remaining > 0 ? e($remaining) : 'Complet' ?></td>
            <td>
              <input
                type="number"
                name="quantities[<?= e($productId) ?>]"
                class="form-control<?= !empty($errors[$errorKey]) ? ' is-invalid' : '' ?>"
                value="<?= e($values['quantities'][$productId] ?? '0') ?>"
                min="0"
                max="<?= e(max(0, $remaining)) ?>"
                aria-label="Places à réserver pour <?= e($product['category_name'] . ' ' . $product['departure_at']) ?>"
                <?= $remaining < 1 ? 'disabled' : '' ?>
              >
              <?php if (!empty($errors[$errorKey])): ?>
                <div class="invalid-feedback"><?= e($errors[$errorKey]) ?></div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php foreach ($errors as $key => $message): ?>
      <?php if (strpos($key, 'product_') === 0 && !empty($message)): ?>
        <?php
        $errorProductId = substr($key, strlen('product_'));
        $isListed = false;
        foreach ($products as $product) {
            if ((string)$product['id'] === $errorProductId) {
                $isListed = true;
                break;
            }
        }
        ?>
        <?php if (!$isListed): ?>
          <p class="text-danger" role="alert"><?= e($message) ?></p>
        <?php endif; ?>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if (!empty($customers) && !empty($products)): ?>
    <button class="btn btn-primary" type="submit">Enregistrer la réservation</button>
  <?php endif; ?>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
