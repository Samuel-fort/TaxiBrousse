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
      <?php foreach ($menuItems as $item): ?>
        <li class="nav-item">
          <a class="nav-link<?= $item['active'] ? ' active' : '' ?>" href="<?= e($item['url']) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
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
  <nav aria-label="Fil d’Ariane" class="mb-3">
    <ol class="breadcrumb">
      <?php foreach ($breadcrumbs as $breadcrumb): ?>
        <li class="breadcrumb-item<?= $breadcrumb['url'] === null ? ' active' : '' ?>"<?= $breadcrumb['url'] === null ? ' aria-current="page"' : '' ?>>
          <?php if ($breadcrumb['url'] !== null): ?>
            <a href="<?= e($breadcrumb['url']) ?>"><?= e($breadcrumb['label']) ?></a>
          <?php else: ?>
            <?= e($breadcrumb['label']) ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </nav>
  <?php foreach ($messages as $message): ?>
    <div class="alert alert-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<script>
document.addEventListener('submit', function (event) {
  var form = event.target;
  if (!(form instanceof HTMLFormElement) || event.defaultPrevented
      || form.querySelector('button[aria-busy="true"]')) {
    return;
  }
  if (form.dataset.submitting === 'true') {
    event.preventDefault();
    return;
  }

  form.dataset.submitting = 'true';
  var button = form.querySelector('button[type="submit"]:not(:disabled)');
  if (button) {
    button.dataset.originalLabel = button.textContent;
    button.disabled = true;
    button.textContent = '';
    var spinner = document.createElement('span');
    spinner.className = 'spinner-border spinner-border-sm me-2';
    spinner.setAttribute('aria-hidden', 'true');
    button.appendChild(spinner);
    button.appendChild(document.createTextNode('Envoi en cours…'));
  }
});

window.addEventListener('pageshow', function () {
  document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
    form.dataset.submitting = 'false';
    var button = form.querySelector('button[type="submit"]');
    if (button && button.dataset.originalLabel !== undefined) {
      button.textContent = button.dataset.originalLabel;
      button.disabled = false;
      delete button.dataset.originalLabel;
    }
  });
});
</script>
<script src="/js/bootstrap.bundle.min.js"></script>
</body>
</html>
