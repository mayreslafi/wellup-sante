<div class="entete">
  <div><h1>Consommation Management</h1><p>Consommations de tous les patients et réponse du médecin.</p></div>
</div>

<form class="outils" method="get" action="consommations.php" role="search">
  <div class="recherche"><?= icone('chercher') ?><label class="sr" for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Patient ou remarque…"></div>
  <select name="statut" aria-label="Statut">
    <option value="">Tous les états</option>
    <option value="attente" <?= $f['statut'] === 'attente' ? 'selected' : '' ?>>En attente</option>
    <?php foreach (RegleHydratation::STATUTS as $k => $lib): ?><option value="<?= $k ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <select name="type" aria-label="Type de boisson">
    <option value="">Toutes les boissons</option>
    <?php foreach (RegleHydratation::BOISSONS as $k => $lib): ?><option value="<?= $k ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <input type="date" name="date" value="<?= e($f['date']) ?>" aria-label="Date" style="width:auto">
  <select name="tri" aria-label="Trier">
    <?php foreach (RegleHydratation::TRIS as $k => [$lib]): ?><option value="<?= $k ?>" <?= $tri === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-vert" type="submit"><?= icone('chercher', 14) ?> Chercher</button>
  <a class="btn btn-clair" href="consommations.php">Réinitialiser</a>
</form>

<div class="table-wrap">
  <table class="tab">
    <thead><tr><th>ID</th><th>Patient</th><th>Quantité</th><th>Type de boisson</th><th>Date</th><th>État</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$liste): ?><tr><td colspan="7" class="vide">Aucune consommation trouvée.</td></tr><?php endif; ?>
    <?php foreach ($liste as $c): ?>
      <tr>
        <td><b>CO-<?= (int) $c['id_consommation'] ?></b></td>
        <td><?= e($c['utilisateur']) ?></td>
        <td><b><?= (int) $c['quantite'] ?> ml</b></td>
        <td><span class="badge badge-cat"><?= e(RegleHydratation::boisson($c['type_boisson'])) ?></span></td>
        <td class="petit"><?= dateFr($c['date_consommation']) ?> <?= heure($c['heure_consommation']) ?></td>
        <td><?= badgeStatut($c['statut']) ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-clair btn-ico" href="voir_consommation.php?id=<?= (int) $c['id_consommation'] ?>" title="Voir le détail"><?= icone('oeil', 15) ?></a>
          <?php if (!$c['id_reponse']): ?>
            <a class="btn btn-vert btn-ico" href="voir_consommation.php?id=<?= (int) $c['id_consommation'] ?>#repondre" title="Répondre"><?= icone('check', 15) ?></a>
          <?php endif; ?>
          <form class="inline" method="post" action="supprimer_consommation.php" data-confirm="Supprimer CO-<?= (int) $c['id_consommation'] ?> (et sa réponse) ?">
            <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id_consommation'] ?>">
            <button class="btn btn-rouge btn-ico" type="submit" title="Supprimer"><?= icone('corbeille', 15) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../layout/_pagination.php'; ?>
