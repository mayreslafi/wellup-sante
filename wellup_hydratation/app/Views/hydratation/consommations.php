<div class="entete">
  <div>
    <h1>Mes consommations</h1>
    <p><?= $resume['total'] ?> consommation(s) · <?= $resume['attente'] ?> en attente · <?= $resume['acceptee'] ?> acceptée(s) · <?= $resume['refusee'] ?> refusée(s)</p>
  </div>
  <a class="btn btn-vert" href="ajouter_consommation.php"><?= icone('plus') ?> Ajouter une consommation</a>
</div>

<form class="outils" method="get" action="consommations.php" role="search">
  <div class="recherche"><?= icone('chercher') ?>
    <label class="sr" for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher dans les remarques…"></div>
  <select name="statut" aria-label="Statut">
    <option value="">Tous les statuts</option>
    <option value="attente" <?= $f['statut'] === 'attente' ? 'selected' : '' ?>>En attente</option>
    <?php foreach (RegleHydratation::STATUTS as $k => $lib): ?><option value="<?= $k ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <select name="type" aria-label="Type de boisson">
    <option value="">Toutes les boissons</option>
    <?php foreach (RegleHydratation::BOISSONS as $k => $lib): ?><option value="<?= $k ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <input type="date" name="date" value="<?= e($f['date']) ?>" aria-label="Date" style="width:auto">
  <select name="tri" aria-label="Trier">
    <?php foreach (RegleHydratation::TRIS as $k => [$lib]): if ($k === 'patient') continue; ?>
      <option value="<?= $k ?>" <?= $tri === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-vert" type="submit"><?= icone('chercher', 14) ?> Chercher</button>
  <a class="btn btn-clair" href="consommations.php">Réinitialiser</a>
</form>

<?php if (!$liste): ?>
  <div class="carte vide"><?= icone('goutte', 40) ?>
    <p><?= ($f['q'] !== '' || $f['statut'] !== '' || $f['type'] !== '' || $f['date'] !== '') ? 'Aucune consommation ne correspond à votre recherche.' : "Vous n'avez encore aucune consommation." ?></p>
    <a class="btn btn-vert" href="ajouter_consommation.php"><?= icone('plus') ?> Ajouter une consommation</a></div>
<?php else: ?>
  <div class="grille-obj">
    <?php foreach ($liste as $c): $st = RegleHydratation::statut($c['statut']); ?>
      <article class="obj <?= $st['code'] === 'refusee' ? 'retard' : ($st['code'] === 'acceptee' ? 'atteint' : '') ?>">
        <div class="obj-haut">
          <h3><a href="detail_consommation.php?id=<?= (int) $c['id_consommation'] ?>"><?= icone('goutte') ?> <?= (int) $c['quantite'] ?> ml</a></h3>
          <?= badgeStatut($c['statut']) ?>
        </div>
        <div class="obj-meta">
          <span class="badge badge-cat"><?= e(RegleHydratation::boisson($c['type_boisson'])) ?></span>
          <span><?= icone('calendrier', 13) ?> <?= dateFr($c['date_consommation']) ?> à <?= heure($c['heure_consommation']) ?></span>
        </div>
        <?php if ($c['remarque']): ?><p class="desc"><?= e($c['remarque']) ?></p><?php endif; ?>
        <?php if ($c['message']): ?><p class="desc" style="color:var(--vert-fonce)"><?= icone('message', 13) ?> « <?= e($c['message']) ?> »</p><?php endif; ?>
        <div class="obj-bas">
          <a class="btn btn-clair btn-sm" href="detail_consommation.php?id=<?= (int) $c['id_consommation'] ?>"><?= icone('oeil', 14) ?> Détail</a>
          <?php if (RegleHydratation::estModifiable($c)): ?>
            <a class="btn btn-contour btn-sm" href="modifier_consommation.php?id=<?= (int) $c['id_consommation'] ?>"><?= icone('crayon', 14) ?> Modifier</a>
          <?php endif; ?>
          <form class="inline" method="post" action="supprimer_consommation.php" data-confirm="Supprimer cette consommation de <?= (int) $c['quantite'] ?> ml ?">
            <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id_consommation'] ?>">
            <button class="btn btn-rouge btn-sm" type="submit"><?= icone('corbeille', 14) ?> Supprimer</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/_pagination.php'; ?>
