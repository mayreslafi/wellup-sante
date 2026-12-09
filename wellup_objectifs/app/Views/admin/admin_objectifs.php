<div class="entete">
  <div><h1>Objectifs des utilisateurs</h1><p>Consultation de tous les objectifs (lecture seule).</p></div>
  <a class="btn btn-vert" href="export_csv.php<?= e(qs(['page' => null])) ?>"><?= icone('export') ?> Exporter en CSV</a>
</div>

<form class="outils" method="get" action="admin_objectifs.php" role="search">
  <div class="recherche"><?= icone('chercher') ?>
    <label class="sr" for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Titre, description ou utilisateur…"></div>
  <select name="statut" aria-label="Statut">
    <option value="">Tous les statuts</option>
    <?php foreach (RegleObjectif::STATUTS as $k => $lib): ?><option value="<?= $k ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
    <option value="retard" <?= $f['statut'] === 'retard' ? 'selected' : '' ?>>En retard</option>
  </select>
  <select name="categorie" aria-label="Catégorie">
    <option value="">Toutes les catégories</option>
    <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $f['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?>
  </select>
  <select name="tri" aria-label="Trier">
    <?php foreach (RegleObjectif::TRIS as $k => [$lib]): ?><option value="<?= $k ?>" <?= $tri === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-vert" type="submit"><?= icone('chercher', 14) ?> Chercher</button>
  <a class="btn btn-clair" href="admin_objectifs.php">Réinitialiser</a>
</form>

<div class="table-wrap">
  <table class="tab">
    <thead><tr><th>ID</th><th>Utilisateur</th><th>Objectif</th><th>Catégorie</th><th>Période</th><th>Progression</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$liste): ?>
      <tr><td colspan="8" class="vide">Aucun objectif trouvé.</td></tr>
    <?php endif; ?>
    <?php foreach ($liste as $o): $ech = RegleObjectif::echeance($o); ?>
      <tr>
        <td><b>OB-<?= (int) $o['id'] ?></b></td>
        <td><?= e($o['user_nom']) ?><br><span class="muted petit"><?= e($o['user_email']) ?></span></td>
        <td><?= e($o['titre']) ?></td>
        <td><span class="badge badge-cat"><?= e($o['categorie']) ?></span></td>
        <td class="petit"><?= dateFr($o['date_debut']) ?> → <?= dateFr($o['date_fin']) ?>
          <?php if ($ech && $ech[0] !== 'ok'): ?><br><span class="badge badge-<?= $ech[0] ?>"><?= e($ech[1]) ?></span><?php endif; ?></td>
        <td><div class="mini-barre"><?= barre((int) $o['progression'], $o['statut']) ?><b><?= (int) $o['progression'] ?>%</b></div>
            <span class="muted petit"><?= (int) $o['nb_terminees'] ?>/<?= (int) $o['nb_etapes'] ?> étapes</span></td>
        <td><?= badgeStatut($o['statut']) ?></td>
        <td><a class="btn btn-clair btn-ico" href="voir_objectif.php?id=<?= (int) $o['id'] ?>" title="Voir le détail"><?= icone('oeil', 15) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../layout/_pagination.php'; ?>
