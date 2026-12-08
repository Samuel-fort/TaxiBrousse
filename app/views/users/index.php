<h1>Comptes</h1>

<table class="table">
  <thead>
    <tr>
      <th>Nom</th>
      <th>Email</th>
      <th>Téléphone</th>
      <th>Rôle</th>
      <th>État</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($users as $user): ?>
      <?php $isCurrentUser = (int)$user['id'] === (int)$_SESSION['user']['id']; ?>
      <tr>
        <td><?= e($user['last_name'] . ' ' . $user['first_name']) ?></td>
        <td><?= e($user['email']) ?></td>
        <td><?= e($user['phone']) ?></td>
        <td>
          <?php if ($isCurrentUser): ?>
            <?= e($user['role'] === 'admin' ? 'Administrateur' : ($user['role'] === 'manager' ? 'Gestionnaire' : 'Utilisateur')) ?>
          <?php else: ?>
            <form method="post" action="/users/role" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($user['id']) ?>">
              <select name="role" aria-label="Rôle de <?= e($user['email']) ?>">
                <option value="user"<?= $user['role'] === 'user' ? ' selected' : '' ?>>Utilisateur</option>
                <option value="manager"<?= $user['role'] === 'manager' ? ' selected' : '' ?>>Gestionnaire</option>
                <option value="admin"<?= $user['role'] === 'admin' ? ' selected' : '' ?>>Administrateur</option>
              </select>
              <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Modifier le rôle de ce compte ?');">Modifier</button>
            </form>
          <?php endif; ?>
        </td>
        <td><?= e($user['status'] === 'active' ? 'Actif' : ($user['status'] === 'disabled' ? 'Désactivé' : 'En attente')) ?></td>
        <td>
          <?php if (!$isCurrentUser): ?>
            <?php if ($user['status'] !== 'active'): ?>
              <form method="post" action="/users/status" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                <input type="hidden" name="status" value="active">
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Activer ce compte ?');">Activer</button>
              </form>
            <?php endif; ?>
            <?php if ($user['status'] !== 'disabled'): ?>
              <form method="post" action="/users/status" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                <input type="hidden" name="status" value="disabled">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Désactiver ce compte ?');">Désactiver</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
