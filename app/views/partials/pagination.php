<nav aria-label="Pagination des passagers">
  <ul class="pagination">
    <?php if ($pagination['previousUrl'] !== null): ?>
      <li class="page-item">
        <a class="page-link" href="<?= e($pagination['previousUrl']) ?>">Précédent</a>
      </li>
    <?php endif; ?>
    <li class="page-item active" aria-current="page">
      <span class="page-link">Page <?= e($pagination['page']) ?> sur <?= e($pagination['totalPages']) ?></span>
    </li>
    <?php if ($pagination['nextUrl'] !== null): ?>
      <li class="page-item">
        <a class="page-link" href="<?= e($pagination['nextUrl']) ?>">Suivant</a>
      </li>
    <?php endif; ?>
  </ul>
</nav>
