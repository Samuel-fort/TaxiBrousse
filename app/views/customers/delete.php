<h1>Supprimer le passager</h1>
<p>Confirmer la suppression de <?= e($customer['first_name'] . ' ' . $customer['last_name']) ?> ?</p>
<p>Les informations seront retirées des listes. Les réservations confirmées pour un départ à venir empêchent cette suppression.</p>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Annuler</a>
</form>
