<h1>Passagers</h1>
<p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Ajouter un passager</a></p>

<?php if (empty($customers)): ?>
  <p>Aucun passager enregistré.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Nom</th>
        <th>Téléphone</th>
        <th>CIN</th>
        <th>Date d’ajout</th>
        <th>Action</th>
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
          <td><a href="<?= e($customer['edit_url']) ?>">Modifier</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($pagination['totalPages'] > 1): ?>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
  <?php endif; ?>
<?php endif; ?>
