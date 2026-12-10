<h1>Réservations</h1>
<p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Créer une réservation</a></p>

<?php if (empty($orders)): ?>
  <p>Aucune réservation enregistrée.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Réservation</th>
        <th>Passager</th>
        <th>État</th>
        <th>Paiement</th>
        <th>Date de création</th>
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
