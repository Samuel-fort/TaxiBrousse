<h1>Lignes</h1>
<?php if ($canManage): ?>
  <p><a class="btn btn-primary" href="<?= e($newUrl) ?>">Ajouter une ligne</a></p>
<?php endif; ?>

<?php if (empty($categories)): ?>
  <p>Aucune ligne enregistrée.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th>Nom</th>
        <th>Origine</th>
        <th>Destination</th>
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
