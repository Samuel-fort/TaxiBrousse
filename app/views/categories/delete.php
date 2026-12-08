<h1>Supprimer la ligne</h1>
<p>Confirmer la suppression de « <?= e($category['name']) ?> » ?</p>
<p>La suppression est impossible tant que cette ligne contient des départs non supprimés.</p>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
