<h1>Passagers</h1>
<p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Ajouter un passager</a></p>

<form method="get" action="/clients" class="row g-2 align-items-end mb-3">
  <div class="col-md-6">
    <label for="customer-search" class="form-label">Recherche</label>
    <input id="customer-search" class="form-control" type="search" name="q" value="<?= e($search) ?>">
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="direction" value="<?= e($direction) ?>">
  <button class="btn btn-primary col-auto" type="submit">Rechercher</button>
</form>

<?php if (empty($customers)): ?>
  <p><?= $hasCriteria ? 'Aucun résultat ne correspond à ces critères.' : 'Aucun passager enregistré.' ?></p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th aria-sort="<?= e($sortStates['last_name']) ?>"><a href="<?= e($sortLinks['last_name']) ?>">Nom</a></th>
        <th aria-sort="<?= e($sortStates['phone']) ?>"><a href="<?= e($sortLinks['phone']) ?>">Téléphone</a></th>
        <th aria-sort="<?= e($sortStates['cin']) ?>"><a href="<?= e($sortLinks['cin']) ?>">CIN</a></th>
        <th aria-sort="<?= e($sortStates['created_at']) ?>"><a href="<?= e($sortLinks['created_at']) ?>">Date d’ajout</a></th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($customers as $customer): ?>
        <tr>
          <td>
            <a href="<?= e($customer['detail_url']) ?>">
              <?= e($customer['last_name'] . ' ' . $customer['first_name']) ?>
            </a>
          </td>
          <td><?= e($customer['phone']) ?></td>
          <td><?= e($customer['cin'] ?? '') ?></td>
          <td><?= e($customer['created_at']) ?></td>
          <td>
            <a href="<?= e($customer['edit_url']) ?>">Modifier</a>
            <?php if ($canManage): ?>
              <a href="<?= e($customer['delete_url']) ?>">Supprimer</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($pagination['totalPages'] > 1): ?>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php endif; ?>
<?php endif; ?>
