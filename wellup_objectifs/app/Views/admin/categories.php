<div class="entete">
  <div><h1>Catégories d'objectifs</h1><p>Ajouter, modifier ou supprimer les catégories proposées aux utilisateurs.</p></div>
  <a class="btn btn-vert" href="ajouter_categorie.php"><?= icone('plus') ?> Nouvelle catégorie</a>
</div>
<form class="outils" method="get" action="categories.php" role="search">
  <div class="recherche"><?= icone('chercher') ?><label class="sr" for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Rechercher une catégorie…"></div>
  <select name="tri" aria-label="Trier">
    <?php foreach (['nom' => 'Nom (A → Z)', 'nom_desc' => 'Nom (Z → A)', 'nb_desc' => 'Plus utilisées', 'id' => 'Ordre de création'] as $k => $lib): ?>
      <option value="<?= $k ?>" <?= $tri === $k ? 'selected' : '' ?>><?= $lib ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-vert" type="submit"><?= icone('chercher', 14) ?> Chercher</button>
  <a class="btn btn-clair" href="categories.php">Réinitialiser</a>
</form>
<div class="table-wrap">
  <table class="tab">
    <thead><tr><th>ID</th><th>Nom</th><th class="num">Objectifs liés</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$liste): ?><tr><td colspan="4" class="vide">Aucune catégorie trouvée.</td></tr><?php endif; ?>
    <?php foreach ($liste as $c): ?>
      <tr>
        <td><b>CA-<?= (int) $c['id'] ?></b></td>
        <td><?= e($c['nom']) ?></td>
        <td class="num"><?= (int) $c['nb_objectifs'] ?></td>
        <td>
          <a class="btn btn-clair btn-ico" href="modifier_categorie.php?id=<?= (int) $c['id'] ?>" title="Modifier"><?= icone('crayon', 15) ?></a>
          <form class="inline" method="post" action="supprimer_categorie.php" data-confirm="Supprimer la catégorie « <?= e($c['nom']) ?> » ?">
            <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn btn-rouge btn-ico" type="submit" <?= $c['nb_objectifs'] > 0 ? 'disabled title="Utilisée par des objectifs : suppression impossible"' : 'title="Supprimer"' ?>><?= icone('corbeille', 15) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../layout/_pagination.php'; ?>
