<h1>Journal des actions</h1>

<?php if (empty($logs)): ?>
  <p>Aucune action enregistrée.</p>
<?php else: ?>
  <table class="table">
    <thead>
      <tr>
        <th scope="col">Date</th>
        <th scope="col">Compte</th>
        <th scope="col">Action</th>
        <th scope="col">Élément</th>
        <th scope="col">Identifiant</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td><?= e($log['created_at']) ?></td>
          <td>
            <?= $log['actor_first_name'] === null
                ? 'Acteur non disponible'
                : e($log['actor_first_name'] . ' ' . $log['actor_last_name']) ?>
          </td>
          <td><?= e(audit_action_label($log['action'])) ?></td>
          <td><?= e(audit_entity_label($log['entity'])) ?></td>
          <td><?= e($log['entity_id']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
