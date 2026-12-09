<div class="entete">
  <div>
    <h1>Mes objectifs</h1>
    <p><?= $resume['en_cours'] ?> en cours · <?= $resume['atteint'] ?> atteint(s) · <?= $resume['abandonne'] ?> abandonné(s)
       <?php if ($resume['en_retard']): ?> · <b style="color:var(--rouge)"><?= $resume['en_retard'] ?> en retard</b><?php endif; ?></p>
  </div>
  <a class="btn btn-vert" href="ajouter_objectif.php"><?= icone('plus') ?> Nouvel objectif</a>
</div>

<form class="outils" method="get" action="objectifs.php" role="search">
  <div class="recherche">
    <?= icone('chercher') ?>
    <label class="sr" for="q">Rechercher</label>
    <input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher un objectif (titre, description)…">
  </div>
  <label class="sr" for="statut">Statut</label>
  <select id="statut" name="statut">
    <option value="">Tous les statuts</option>
    <?php foreach (RegleObjectif::STATUTS as $k => $lib): ?>
      <option value="<?= $k ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
    <?php endforeach; ?>
    <option value="retard" <?= $f['statut'] === 'retard' ? 'selected' : '' ?>>En retard</option>
  </select>
  <label class="sr" for="categorie">Catégorie</label>
  <select id="categorie" name="categorie">
    <option value="">Toutes les catégories</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= (int) $f['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="sr" for="tri">Trier</label>
  <select id="tri" name="tri">
    <?php foreach (RegleObjectif::TRIS as $k => [$lib]): ?>
      <option value="<?= $k ?>" <?= $tri === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-vert" type="submit"><?= icone('chercher', 14) ?> Chercher</button>
  <a class="btn btn-clair" href="objectifs.php">Réinitialiser</a>
</form>

<?php if (!$liste): ?>
  <div class="carte vide">
    <?= icone('cible', 40) ?>
    <p><?= ($f['q'] !== '' || $f['statut'] !== '' || $f['categorie_id']) ? 'Aucun objectif ne correspond à votre recherche.' : "Vous n'avez encore aucun objectif." ?></p>
    <a class="btn btn-vert" href="ajouter_objectif.php"><?= icone('plus') ?> Créer un objectif</a>
  </div>
<?php else: ?>
  <div class="grille-obj">
    <?php foreach ($liste as $o): require __DIR__ . '/_carte_objectif.php'; endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/_pagination.php'; ?>
