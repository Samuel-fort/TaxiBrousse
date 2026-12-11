<h1>Réservations</h1>
<p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Créer une réservation</a></p>

<form method="get" action="/orders" class="row g-2 align-items-end mb-3">
  <div class="col-md-4">
    <label for="order-search" class="form-label">Recherche</label>
    <input id="order-search" class="form-control" type="search" name="q" value="<?= e($search) ?>">
  </div>
  <div class="col-md-3">
    <label for="order-status-filter" class="form-label">Statut</label>
    <select id="order-status-filter" class="form-select" name="status">
      <option value="">Tous les statuts</option>
      <option value="confirmed"<?= $filters['status'] === 'confirmed' ? ' selected' : '' ?>>Confirmée</option>
      <option value="cancelled"<?= $filters['status'] === 'cancelled' ? ' selected' : '' ?>>Annulée</option>
    </select>
  </div>
  <div class="col-md-3">
    <label for="order-paid-filter" class="form-label">Paiement</label>
    <select id="order-paid-filter" class="form-select" name="paid">
      <option value="">Tous les paiements</option>
      <option value="1"<?= $filters['paid'] === '1' ? ' selected' : '' ?>>Payée</option>
      <option value="0"<?= $filters['paid'] === '0' ? ' selected' : '' ?>>Non payée</option>
    </select>
  </div>
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <input type="hidden" name="direction" value="<?= e($direction) ?>">
  <button class="btn btn-primary col-auto" type="submit">Rechercher</button>
</form>

<?php if (empty($orders)): ?>
  <p><?= $hasCriteria ? 'Aucun résultat ne correspond à ces critères.' : 'Aucune réservation enregistrée.' ?></p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th aria-sort="<?= e($sortStates['id']) ?>"><a href="<?= e($sortLinks['id']) ?>">Réservation</a></th>
        <th aria-sort="<?= e($sortStates['customer_name']) ?>"><a href="<?= e($sortLinks['customer_name']) ?>">Passager</a></th>
        <th aria-sort="<?= e($sortStates['status']) ?>"><a href="<?= e($sortLinks['status']) ?>">État</a></th>
        <th aria-sort="<?= e($sortStates['paid']) ?>"><a href="<?= e($sortLinks['paid']) ?>">Paiement</a></th>
        <th aria-sort="<?= e($sortStates['created_at']) ?>"><a href="<?= e($sortLinks['created_at']) ?>">Date de création</a></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td><a href="<?= e($order['detail_url']) ?>"><?= e($order['id']) ?></a></td>
          <td><?= e($order['customer_last_name'] . ' ' . $order['customer_first_name']) ?></td>
          <td><?= e($order['status'] === 'confirmed' ? 'Confirmée' : 'Annulée') ?></td>
          <td><?= e((int)$order['paid'] === 1 ? 'Payée' : 'Non payée') ?></td>
          <td><?= e($order['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($pagination['totalPages'] > 1): ?>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php endif; ?>
<?php endif; ?>
