<div class="entete"><div><h1>Gestion des Réponses</h1><p>Réponses envoyées aux patients (modifier / supprimer).</p></div></div>

<form class="outils" method="get" action="reponses.php" role="search">
  <div class="recherche"><?= icone('chercher') ?><label class="sr" for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Message ou patient…"></div>
  <select name="statut" aria-label="Statut">
    <option value="">Tous les statuts</option>
    <?php foreach (RegleHydratation::STATUTS as $k => $lib): ?><option value="<?= $k ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <select name="tri" aria-label="Trier">
    <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
    <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
  </select>
  <button class="btn btn-vert" type="submit"><?= icone('chercher', 14) ?> Chercher</button>
  <a class="btn btn-clair" href="reponses.php">Réinitialiser</a>
</form>

<div class="table-wrap">
  <table class="tab">
    <thead><tr><th>ID Réponse</th><th>ID Consommation</th><th>Patient</th><th>Contenu</th><th>Statut</th><th>Date de réponse</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$liste): ?><tr><td colspan="7" class="vide">Aucune réponse trouvée.</td></tr><?php endif; ?>
    <?php foreach ($liste as $r): ?>
      <tr>
        <td><b>RE-<?= (int) $r['id_reponse'] ?></b></td>
        <td><a href="voir_consommation.php?id=<?= (int) $r['id_consommation'] ?>">CO-<?= (int) $r['id_consommation'] ?></a><br><span class="muted petit"><?= (int) $r['quantite'] ?> ml</span></td>
        <td><?= e($r['utilisateur']) ?></td>
        <td style="max-width:320px"><?= e($r['message']) ?></td>
        <td><?= badgeStatut($r['statut']) ?></td>
        <td class="petit"><?= dateFr($r['date_reponse']) ?> <?= substr($r['date_reponse'], 11, 5) ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-clair btn-ico" href="modifier_reponse.php?id=<?= (int) $r['id_reponse'] ?>" title="Modifier"><?= icone('crayon', 15) ?></a>
          <form class="inline" method="post" action="supprimer_reponse.php" data-confirm="Supprimer RE-<?= (int) $r['id_reponse'] ?> ? La consommation repassera « En attente ».">
            <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $r['id_reponse'] ?>">
            <button class="btn btn-rouge btn-ico" type="submit" title="Supprimer"><?= icone('corbeille', 15) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../layout/_pagination.php'; ?>
