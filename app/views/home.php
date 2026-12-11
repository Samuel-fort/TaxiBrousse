<h1>Accueil</h1>

<?php if ($currentUser === null): ?>
  <p>Connectez-vous pour accéder aux outils de gestion de la coopérative.</p>
  <p>
    <a class="btn btn-primary" href="/login">Connexion</a>
    <a class="btn btn-secondary" href="/register">Inscription</a>
  </p>
<?php else: ?>
  <p>Bonjour <?= e($currentUser['first_name']) ?> <?= e($currentUser['last_name']) ?>.</p>
  <h2>Accès disponibles</h2>
  <ul>
    <?php foreach ($menuItems as $item): ?>
      <li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
