<h1>Tableau de bord</h1>

<form method="get" action="/dashboard" class="row g-2 align-items-end mb-4">
  <div class="col-sm-4 col-md-3">
    <label for="period-from" class="form-label">Du</label>
    <input id="period-from" class="form-control" type="date" name="from" value="<?= e($startDate) ?>" required>
  </div>
  <div class="col-sm-4 col-md-3">
    <label for="period-to" class="form-label">Au</label>
    <input id="period-to" class="form-control" type="date" name="to" value="<?= e($endDate) ?>" required>
  </div>
  <div class="col-sm-4 col-md-3">
    <button class="btn btn-primary" type="submit">Afficher la période</button>
  </div>
</form>

<?php if ($error !== ''): ?>
  <p class="text-danger" role="alert"><?= e($error) ?></p>
<?php else: ?>
  <h2>Indicateurs</h2>
  <p>Période des départs : <?= e($periodLabel) ?></p>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th scope="col">Indicateur</th>
          <th scope="col">Valeur</th>
          <th scope="col">Période</th>
          <th scope="col">Source</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <th scope="row">Montant encaissé</th>
          <td><?= e(number_format($metrics['collected_amount'], 0, ',', ' ')) ?> Ar</td>
          <td><?= e($periodLabel) ?></td>
          <td>Réservations confirmées et payées, prix des lignes de réservation. <a href="/orders?status=confirmed&amp;paid=1">Voir les réservations</a></td>
        </tr>
        <tr>
          <th scope="row">Places réservées</th>
          <td><?= e($metrics['reserved_seats']) ?></td>
          <td><?= e($periodLabel) ?></td>
          <td>Quantités des lignes de réservations confirmées. <a href="/orders?status=confirmed">Voir les réservations</a></td>
        </tr>
        <tr>
          <th scope="row">Taux de remplissage</th>
          <td><?= e(number_format($metrics['fill_rate'], 1, ',', ' ')) ?> %</td>
          <td><?= e($periodLabel) ?></td>
          <td>Places réservées divisées par les places disponibles des départs. <a href="/products">Voir les départs</a></td>
        </tr>
        <tr>
          <th scope="row">Réservations impayées</th>
          <td><?= e($metrics['unpaid_orders']) ?></td>
          <td><?= e($periodLabel) ?></td>
          <td>Réservations confirmées non payées. <a href="/orders?status=confirmed&amp;paid=0">Voir les réservations impayées</a></td>
        </tr>
      </tbody>
    </table>
  </div>

  <h2>Places réservées par ligne</h2>
  <p>Période des départs : <?= e($periodLabel) ?>. Source : réservations confirmées et lignes de réservation.</p>
  <?php if (empty($categories)): ?>
    <p>Aucun départ n'est prévu sur cette période. <a href="/products">Voir les départs</a></p>
  <?php else: ?>
    <?php
    $maxReservedSeats = 0;
    foreach ($categories as $category) {
        $maxReservedSeats = max($maxReservedSeats, (int)$category['reserved_seats']);
    }
    ?>
    <table class="table">
      <thead>
        <tr>
          <th scope="col">Ligne</th>
          <th scope="col">Places réservées</th>
          <th scope="col">Représentation</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $category): ?>
          <?php
          $reservedSeats = (int)$category['reserved_seats'];
          $barWidth = $maxReservedSeats > 0 ? $reservedSeats / $maxReservedSeats * 100 : 0;
          $categoryUrl = '/categories?' . http_build_query(array('q' => $category['name']));
          ?>
          <tr>
            <th scope="row"><a href="<?= e($categoryUrl) ?>"><?= e($category['name']) ?></a></th>
            <td><?= e($reservedSeats) ?></td>
            <td>
              <div class="progress" role="img" aria-label="<?= e($reservedSeats) ?> places réservées">
                <div class="progress-bar" style="width: <?= e($barWidth) ?>%"></div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p><a href="/categories">Voir les lignes</a></p>
  <?php endif; ?>

  <h2>Départs presque complets</h2>
  <p>Période des départs : <?= e($periodLabel) ?>. Seuil : 90 % des places réservées. Source : départs et réservations confirmées.</p>
  <?php if (empty($departures)): ?>
    <p>Aucun départ à venir n'atteint 90 % de remplissage sur cette période.</p>
  <?php else: ?>
    <ul>
      <?php foreach ($departures as $departure): ?>
        <?php
        $productDate = substr($departure['departure_at'], 0, 10);
        $productUrl = '/products?' . http_build_query(array(
            'category_id' => $departure['category_id'],
            'date' => $productDate
        ));
        ?>
        <li>
          <a href="<?= e($productUrl) ?>"><?= e($departure['category_name']) ?>, <?= e($departure['departure_at']) ?></a> :
          <?= e($departure['reserved_seats']) ?> places réservées sur <?= e($departure['seats']) ?>.
        </li>
      <?php endforeach; ?>
    </ul>
    <p><a href="/products">Voir les départs</a></p>
  <?php endif; ?>
<?php endif; ?>
