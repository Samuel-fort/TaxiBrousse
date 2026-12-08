<p><a href="<?= e($returnUrl) ?>">Retour à la liste des passagers</a></p>
<h1><?= e($customer['last_name'] . ' ' . $customer['first_name']) ?></h1>
<p>
  <a class="btn btn-secondary" href="<?= e($editUrl) ?>">Modifier</a>
  <a class="btn btn-outline-danger" href="<?= e($deleteUrl) ?>">Supprimer</a>
</p>

<dl class="row">
  <dt class="col-sm-3">Téléphone</dt>
  <dd class="col-sm-9"><?= e($customer['phone']) ?></dd>

  <dt class="col-sm-3">CIN</dt>
  <dd class="col-sm-9"><?= e($customer['cin'] ?? '') ?></dd>

  <dt class="col-sm-3">Date d’ajout</dt>
  <dd class="col-sm-9"><?= e($customer['created_at']) ?></dd>
</dl>

<h2 class="h4 mt-4">Réservations</h2>
<?php if (empty($orders)): ?>
  <p>Aucune réservation pour ce passager.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Réservation</th>
        <th>État</th>
        <th>Paiement</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td><?= e($order['id']) ?></td>
          <td><?= e($order['status'] === 'confirmed' ? 'Confirmée' : 'Annulée') ?></td>
          <td><?= e((int)$order['paid'] === 1 ? 'Payée' : 'Non payée') ?></td>
          <td><?= e($order['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
