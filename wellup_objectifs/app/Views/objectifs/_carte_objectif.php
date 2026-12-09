<?php
/* Carte d'un objectif (attend $o) */
$ech = RegleObjectif::echeance($o);
$cls = $o['statut'] . ($ech && $ech[0] === 'retard' ? ' retard' : '');
?>
<article class="obj <?= e($cls) ?>">
  <div class="obj-haut">
    <h3><a href="detail_objectif.php?id=<?= (int) $o['id'] ?>"><?= e($o['titre']) ?></a></h3>
    <?= badgeStatut($o['statut']) ?>
  </div>
  <?php if ($o['description']): ?><p class="desc"><?= e($o['description']) ?></p><?php endif; ?>
  <div class="obj-meta">
    <span class="badge badge-cat"><?= icone('tag', 12) ?> <?= e($o['categorie']) ?></span>
    <span><?= icone('calendrier', 13) ?> <?= dateFr($o['date_debut']) ?> → <?= dateFr($o['date_fin']) ?></span>
    <?php if ($ech): ?><span class="badge badge-<?= $ech[0] ?>"><?= e($ech[1]) ?></span><?php endif; ?>
  </div>
  <div>
    <div class="obj-prog"><span><?= (int) $o['nb_terminees'] ?> / <?= (int) $o['nb_etapes'] ?> étape(s)</span><span><?= (int) $o['progression'] ?> %</span></div>
    <?= barre((int) $o['progression'], $o['statut']) ?>
  </div>
  <div class="obj-bas">
    <a class="btn btn-clair btn-sm" href="detail_objectif.php?id=<?= (int) $o['id'] ?>"><?= icone('liste', 14) ?> Étapes</a>
    <?php if (RegleObjectif::estModifiable($o)): ?>
      <a class="btn btn-contour btn-sm" href="modifier_objectif.php?id=<?= (int) $o['id'] ?>"><?= icone('crayon', 14) ?> Modifier</a>
    <?php endif; ?>
    <form class="inline" method="post" action="supprimer_objectif.php" data-confirm="Supprimer « <?= e($o['titre']) ?> » et toutes ses étapes ?">
      <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
      <button class="btn btn-rouge btn-sm" type="submit"><?= icone('corbeille', 14) ?> Supprimer</button>
    </form>
  </div>
</article>
