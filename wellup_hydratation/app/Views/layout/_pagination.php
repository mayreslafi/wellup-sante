<?php /* Pagination réutilisable : attend $pg = ['page','pages','total'] */ ?>
<?php if ($pg['pages'] > 1): ?>
<nav class="pagination" aria-label="Pagination">
  <?php if ($pg['page'] > 1): ?>
    <a href="<?= e(qs(['page' => $pg['page'] - 1])) ?>"><?= icone('gauche', 14) ?> Précédent</a>
  <?php else: ?><span class="off"><?= icone('gauche', 14) ?> Précédent</span><?php endif; ?>
  <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
    <?php if ($i === 1 || $i === $pg['pages'] || abs($i - $pg['page']) <= 2): ?>
      <?= $i === $pg['page'] ? '<span class="actif">' . $i . '</span>' : '<a href="' . e(qs(['page' => $i])) . '">' . $i . '</a>' ?>
    <?php elseif (abs($i - $pg['page']) === 3): ?><span class="off">…</span><?php endif; ?>
  <?php endfor; ?>
  <?php if ($pg['page'] < $pg['pages']): ?>
    <a href="<?= e(qs(['page' => $pg['page'] + 1])) ?>">Suivant <?= icone('droite', 14) ?></a>
  <?php else: ?><span class="off">Suivant <?= icone('droite', 14) ?></span><?php endif; ?>
</nav>
<?php endif; ?>
<p class="muted petit" style="text-align:center;margin-top:8px"><?= (int) $pg['total'] ?> résultat(s) — page <?= (int) $pg['page'] ?> / <?= (int) $pg['pages'] ?></p>
