<h1>Lignes</h1>
<?php if ($canManage): ?>
  <p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Ajouter une ligne</a></p>
<?php endif; ?>

<form method="get" action="/categories" class="row g-2 align-items-end mb-3">
  <div class="col-md-6">
    <label for="category-search" class="form-label">Recherche</label>
    <input id="category-search" class="form-control" type="search" name="q" value="<?= e($search) ?>">
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="direction" value="<?= e($direction) ?>">
  <button class="btn btn-primary col-auto" type="submit">Rechercher</button>
</form>

<?php if (empty($categories)): ?>
  <p><?= $hasCriteria ? 'Aucun résultat ne correspond à ces critères.' : 'Aucune ligne enregistrée.' ?></p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th aria-sort="<?= e($sortStates['name']) ?>"><a href="<?= e($sortLinks['name']) ?>">Nom</a></th>
        <th aria-sort="<?= e($sortStates['origin']) ?>"><a href="<?= e($sortLinks['origin']) ?>">Origine</a></th>
        <th aria-sort="<?= e($sortStates['destination']) ?>"><a href="<?= e($sortLinks['destination']) ?>">Destination</a></th>
        <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($categories as $category): ?>
        <tr>
          <td><a href="<?= e($category['detail_url']) ?>"><?= e($category['name']) ?></a></td>
          <td><?= e($category['origin']) ?></td>
          <td><?= e($category['destination']) ?></td>
          <?php if ($canManage): ?>
            <td>
              <div class="d-flex gap-2">
                <a href="<?= e($category['edit_url']) ?>">Modifier</a>
                <a href="<?= e($category['delete_url']) ?>">Supprimer</a>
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
