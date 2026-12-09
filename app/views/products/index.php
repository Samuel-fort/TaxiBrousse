<h1>Départs</h1>
<?php if ($canManage): ?>
  <p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Ajouter un départ</a></p>
<?php endif; ?>

<?php if (empty($products)): ?>
  <p>Aucun départ enregistré.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Ligne</th>
        <th>Date de départ</th>
        <th>Prix (ariary)</th>
        <th>Places restantes</th>
        <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $product): ?>
        <tr>
          <td><a href="<?= e($product['detail_url']) ?>"><?= e($product['category_name']) ?></a></td>
          <td><?= e($product['departure_at']) ?></td>
          <td><?= e($product['price']) ?></td>
          <td><?= e($product['seats_remaining']) ?></td>
          <?php if ($canManage): ?>
            <td>
              <div class="d-flex gap-2">
                <a href="<?= e($product['edit_url']) ?>">Modifier</a>
                <a href="<?= e($product['delete_url']) ?>">Supprimer</a>
              </div>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($pagination['totalPages'] > 1): ?>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php endif; ?>
<?php endif; ?>
