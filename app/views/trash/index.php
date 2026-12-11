<h1>Corbeille</h1>

<?php if (empty($items)): ?>
  <p>Aucun élément supprimé.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th scope="col">Type</th>
        <th scope="col">Élément</th>
        <th scope="col">Date de suppression</th>
        <th scope="col">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['type_label']) ?></td>
          <td><?= e($item['label']) ?></td>
          <td><?= e($item['deleted_at']) ?></td>
          <td>
            <form method="post" action="/trash/<?= e($item['type']) ?>/<?= e($item['id']) ?>/restore">
              <?= csrf_field() ?>
              <button class="btn btn-primary btn-sm" type="submit">Restaurer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
