<p><a href="<?= e($returnUrl) ?>">Retour à la liste des lignes</a></p>
<h1><?= e($category['name']) ?></h1>

<?php if ($canManage): ?>
  <p>
    <a class="btn btn-secondary" href="<?= e($editUrl) ?>">Modifier</a>
    <a class="btn btn-outline-danger" href="<?= e($deleteUrl) ?>">Supprimer</a>
  </p>
<?php endif; ?>

<?php require __DIR__ . '/../partials/audit-history.php'; ?>

<dl class="row">
  <dt class="col-sm-3">Origine</dt>
  <dd class="col-sm-9"><?= e($category['origin']) ?></dd>
  <dt class="col-sm-3">Destination</dt>
  <dd class="col-sm-9"><?= e($category['destination']) ?></dd>
</dl>

<h2 class="h4 mt-4">Départs</h2>
<?php if (empty($products)): ?>
  <p>Aucun départ enregistré pour cette ligne.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Date de départ</th>
        <th>Prix (ariary)</th>
        <th>Places</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $product): ?>
        <tr>
          <td><?= e($product['departure_at']) ?></td>
          <td><?= e($product['price']) ?></td>
          <td><?= e($product['seats']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
