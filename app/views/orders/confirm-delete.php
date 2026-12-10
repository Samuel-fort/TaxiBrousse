<h1>Supprimer la réservation</h1>
<p>Confirmer la suppression logique de la réservation <?= e($orderId) ?> pour <?= e($customerName) ?> ?</p>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
  <a class="btn btn-secondary" href="<?= e($cancelUrl) ?>">Retour à la réservation</a>
</form>
