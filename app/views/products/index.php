<h1>Départs</h1>
<?php if ($canManage): ?>
  <p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Ajouter un départ</a></p>
<?php endif; ?>

<form method="get" action="/products" class="row g-2 align-items-end mb-3">
  <div class="col-md-4">
    <label for="product-search" class="form-label">Recherche</label>
    <input id="product-search" class="form-control" type="search" name="q" value="<?= e($search) ?>">
  </div>
  <div class="col-md-3">
    <label for="category-filter" class="form-label">Ligne</label>
    <select id="category-filter" class="form-select" name="category_id">
      <option value="">Toutes les lignes</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= e($category['id']) ?>"<?= (string)$filters['category_id'] === (string)$category['id'] ? ' selected' : '' ?>>
          <?= e($category['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3">
    <label for="departure-date-filter" class="form-label">Date de départ</label>
    <input id="departure-date-filter" class="form-control" type="date" name="date" value="<?= e($filters['date']) ?>">
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="direction" value="<?= e($direction) ?>">
  <button class="btn btn-primary col-auto" type="submit">Rechercher</button>
</form>

<?php if (empty($products)): ?>
  <p><?= $hasCriteria ? 'Aucun résultat ne correspond à ces critères.' : 'Aucun départ enregistré.' ?></p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th aria-sort="<?= e($sortStates['category_name']) ?>"><a href="<?= e($sortLinks['category_name']) ?>">Ligne</a></th>
        <th aria-sort="<?= e($sortStates['departure_at']) ?>"><a href="<?= e($sortLinks['departure_at']) ?>">Date de départ</a></th>
        <th aria-sort="<?= e($sortStates['price']) ?>"><a href="<?= e($sortLinks['price']) ?>">Prix (ariary)</a></th>
        <th aria-sort="<?= e($sortStates['seats_remaining']) ?>"><a href="<?= e($sortLinks['seats_remaining']) ?>">Places restantes</a></th>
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
