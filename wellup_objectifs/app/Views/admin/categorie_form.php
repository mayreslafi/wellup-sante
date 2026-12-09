<div class="entete">
  <div><h1><?= $mode === 'ajouter' ? 'Nouvelle catégorie' : 'Modifier la catégorie' ?></h1>
    <?php if ($mode === 'modifier'): ?><p><?= (int) $nbObjectifs ?> objectif(s) utilisent cette catégorie.</p><?php endif; ?></div>
  <a class="btn btn-clair" href="categories.php"><?= icone('gauche', 14) ?> Catégories</a>
</div>
<form class="carte carte-bord" style="max-width:560px" method="post" novalidate data-controle
      action="<?= $mode === 'ajouter' ? 'ajouter_categorie.php' : 'modifier_categorie.php?id=' . (int) $id ?>">
  <?= champCsrf() ?>
  <?php if ($mode === 'modifier'): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
  <div class="champ <?= $erreur ? 'erreur' : '' ?>">
    <label for="nom">Nom de la catégorie *</label>
    <input type="text" id="nom" name="nom" maxlength="60" data-requis data-min="2" data-max="60" data-label="Le nom de la catégorie" value="<?= e($nom) ?>" placeholder="Ex. : Bien-être" autofocus>
    <div class="aide">2 à 60 caractères, nom unique.</div>
    <?php if ($erreur): ?><div class="msg-erreur"><?= e($erreur) ?></div><?php endif; ?>
  </div>
  <div class="actions">
    <button class="btn btn-vert" type="submit"><?= icone('check') ?> <?= $mode === 'ajouter' ? 'Ajouter' : 'Enregistrer' ?></button>
    <a class="btn btn-clair" href="categories.php">Annuler</a>
  </div>
</form>
