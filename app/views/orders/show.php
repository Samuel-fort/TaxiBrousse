<p><a href="<?= e($returnUrl) ?>">Retour à la liste des réservations</a></p>
<h1>Réservation <?= e($order['id']) ?></h1>

<dl class="row">
  <dt class="col-sm-3">Passager</dt>
  <dd class="col-sm-9"><?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>)</dd>
  <dt class="col-sm-3">Créée par</dt>
  <dd class="col-sm-9"><?= e($order['user_name']) ?></dd>
  <dt class="col-sm-3">État</dt>
  <dd class="col-sm-9"><?= e($order['status'] === 'confirmed' ? 'Confirmée' : 'Annulée') ?></dd>
  <dt class="col-sm-3">Paiement</dt>
  <dd class="col-sm-9"><?= e((int)$order['paid'] === 1 ? 'Payée' : 'Non payée') ?></dd>
  <dt class="col-sm-3">Date de création</dt>
  <dd class="col-sm-9"><?= e($order['created_at']) ?></dd>
</dl>

<h2 class="h4 mt-4">Départs réservés</h2>
<?php if (empty($lines)): ?>
  <p>Cette réservation ne contient aucune ligne.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Ligne</th>
        <th>Départ</th>
        <th>Quantité</th>
        <th>Prix unitaire (ariary)</th>
        <th>Total (ariary)</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($lines as $line): ?>
        <tr>
          <td><?= e($line['category_name'] ?? 'Ligne supprimée') ?></td>
          <td><?= e($line['departure_at'] ?? '') ?></td>
          <td><?= e($line['quantity']) ?></td>
          <td><?= e($line['unit_price']) ?></td>
          <td><?= e($line['total']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="4">Total de la réservation</th>
        <th><?= e($total) ?> ariary</th>
      </tr>
    </tfoot>
  </table>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2">
  <?php if ($canEdit): ?>
    <a class="btn btn-secondary" href="<?= e($editUrl) ?>">Modifier</a>
  <?php endif; ?>

  <?php if ($order['status'] === 'confirmed'): ?>
    <form method="post" action="<?= e($paymentUrl) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="paid" value="<?= (int)$order['paid'] === 1 ? '0' : '1' ?>">
      <button class="btn btn-outline-primary" type="submit">
        Marquer comme <?= (int)$order['paid'] === 1 ? 'non payée' : 'payée' ?>
      </button>
    </form>
    <a class="btn btn-outline-danger" href="<?= e($cancelUrl) ?>">Annuler la réservation</a>
  <?php endif; ?>

  <?php if ($canManage): ?>
    <a class="btn btn-danger" href="<?= e($deleteUrl) ?>">Supprimer</a>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../partials/audit-history.php'; ?>
