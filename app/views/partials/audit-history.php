<h2 class="h4 mt-4">Historique</h2>
<?php if (empty($history)): ?>
  <p>Aucune action enregistrée pour cet élément.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th scope="col">Date</th>
        <th scope="col">Compte</th>
        <th scope="col">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($history as $entry): ?>
        <tr>
          <td><?= e($entry['created_at']) ?></td>
          <td>
            <?= $entry['actor_first_name'] === null
                ? 'Acteur non disponible'
                : e($entry['actor_first_name'] . ' ' . $entry['actor_last_name']) ?>
          </td>
          <td><?= e(audit_action_label($entry['action'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
