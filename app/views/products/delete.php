<h1>Supprimer le départ</h1>
<p>Confirmer la suppression du départ « <?= e($product['departure_at']) ?> » de la ligne « <?= e($product['category_name']) ?> » ?</p>
<p>La suppression est impossible si une réservation confirmée existe pour ce départ.</p>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
