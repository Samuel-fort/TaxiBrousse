<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body>
<header class="border-bottom">
  <nav class="navbar navbar-expand-lg container" aria-label="Navigation principale">
    <a class="navbar-brand" href="/">Coopérative taxi-brousse</a>
    <ul class="navbar-nav">
      <?php
      $roleLevels = array('visitor' => 0, 'user' => 1, 'manager' => 2, 'admin' => 3);
      $currentLevel = isset($roleLevels[$role]) ? $roleLevels[$role] : -1;
      foreach ($menuItems as $item):
          if (!isset($roleLevels[$item['role']]) || $currentLevel < $roleLevels[$item['role']]):
              continue;
          endif;
      ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
        </li>
      <?php endforeach; ?>
      <?php if ($role === 'visitor'): ?>
        <li class="nav-item">
          <a class="nav-link" href="/login">Connexion</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/register">Inscription</a>
        </li>
      <?php else: ?>
        <li class="nav-item">
          <form method="post" action="/logout">
            <?= csrf_field() ?>
            <button class="btn btn-link nav-link" type="submit">Déconnexion</button>
          </form>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
</header>
<main class="container py-4">
  <?php foreach ($messages as $message): ?>
    <div class="alert alert-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<script src="/js/bootstrap.bundle.min.js"></script>
</body>
</html>
