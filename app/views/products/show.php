<p><a href="<?= e($returnUrl) ?>">Retour à la liste des départs</a></p>
<h1><?= e($product['category_name']) ?></h1>

<?php if ($canManage): ?>
  <p>
    <a class="btn btn-secondary" href="<?= e($editUrl) ?>">Modifier</a>
    <a class="btn btn-outline-danger" href="<?= e($deleteUrl) ?>">Supprimer</a>
  </p>
<?php endif; ?>

<?php require __DIR__ . '/../partials/audit-history.php'; ?>

<dl class="row">
  <dt class="col-sm-3">Date de départ</dt>
  <dd class="col-sm-9"><?= e($product['departure_at']) ?></dd>
  <dt class="col-sm-3">Prix</dt>
  <dd class="col-sm-9"><?= e($product['price']) ?> ariary</dd>
  <dt class="col-sm-3">Places</dt>
  <dd class="col-sm-9"><?= e($product['seats']) ?></dd>
</dl>

<h2 class="h4 mt-4">Réservations</h2>
<?php if (empty($reservations)): ?>
  <p>Aucune réservation enregistrée pour ce départ.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Réservation</th>
        <th>Passager</th>
        <th>État</th>
        <th>Paiement</th>
        <th>Quantité</th>
        <th>Prix unitaire</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($reservations as $reservation): ?>
        <tr>
          <td><?= e($reservation['id']) ?></td>
          <td><?= e($reservation['customer_name']) ?> (<?= e($reservation['customer_phone']) ?>)</td>
          <td><?= e($reservation['status'] === 'confirmed' ? 'Confirmée' : 'Annulée') ?></td>
          <td><?= e((int)$reservation['paid'] === 1 ? 'Payée' : 'Non payée') ?></td>
          <td><?= e($reservation['quantity']) ?></td>
          <td><?= e($reservation['unit_price']) ?> ariary</td>
          <td><?= e($reservation['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
