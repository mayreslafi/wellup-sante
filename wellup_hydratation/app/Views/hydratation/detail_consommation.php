<?php $st = RegleHydratation::statut($c['statut']); $pct = RegleHydratation::pourcentage($totalJour, (int) $p['objectif']); ?>
<div class="entete">
  <div>
    <a href="consommations.php" class="petit" style="text-decoration:none"><?= icone('gauche', 13) ?> Mes consommations</a>
    <h1 style="margin-top:6px"><?= icone('goutte', 26) ?> <?= (int) $c['quantite'] ?> ml de <?= e(mb_strtolower(RegleHydratation::boisson($c['type_boisson']))) ?></h1>
    <div class="obj-meta"><?= badgeStatut($c['statut']) ?>
      <span><?= icone('calendrier', 13) ?> <?= dateFr($c['date_consommation']) ?> à <?= heure($c['heure_consommation']) ?></span>
      <span class="badge badge-cat">CO-<?= (int) $c['id_consommation'] ?></span></div>
  </div>
  <div class="actions">
    <?php if (RegleHydratation::estModifiable($c)): ?>
      <a class="btn btn-contour" href="modifier_consommation.php?id=<?= (int) $c['id_consommation'] ?>"><?= icone('crayon', 14) ?> Modifier</a>
    <?php endif; ?>
    <form class="inline" method="post" action="supprimer_consommation.php" data-confirm="Supprimer cette consommation ? La réponse du médecin sera supprimée aussi.">
      <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id_consommation'] ?>">
      <button class="btn btn-rouge" type="submit"><?= icone('corbeille', 14) ?> Supprimer</button>
    </form>
  </div>
</div>

<div class="detail">
  <section class="carte <?= $st['code'] === 'refusee' ? 'carte-bord rouge' : 'carte-bord' ?>">
    <h2><?= icone('message') ?> Réponse du médecin</h2>
    <?php if (!$c['id_reponse']): ?>
      <div class="verrou" style="border-color:var(--orange);color:var(--orange);background:var(--orange-clair)">En attente : le médecin n'a pas encore répondu à cette consommation.</div>
    <?php else: ?>
      <p><?= badgeStatut($c['statut']) ?> <span class="muted petit">le <?= dateFr($c['date_reponse']) ?> à <?= substr($c['date_reponse'], 11, 5) ?></span></p>
      <blockquote class="citation">« <?= e($c['message']) ?> »</blockquote>
      <div class="verrou">Cette consommation a reçu une réponse : elle ne peut plus être modifiée (seulement supprimée).</div>
    <?php endif; ?>
    <?php if ($c['remarque']): ?><h3>Ma remarque</h3><p><?= e($c['remarque']) ?></p><?php endif; ?>
  </section>
  <aside class="carte" style="text-align:center">
    <h3>Total du <?= dateFr($c['date_consommation']) ?></h3>
    <div class="anneau" style="--p:<?= min(100, $pct) ?>;margin:auto" data-label="<?= $pct ?>%"></div>
    <p class="muted petit"><?= $totalJour ?> ml sur un objectif de <?= (int) $p['objectif'] ?> ml</p>
  </aside>
</div>
