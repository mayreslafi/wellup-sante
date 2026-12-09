<div class="entete">
  <div><h1>Modifier l'objectif</h1><p><?= e($o['titre']) ?></p></div>
  <a class="btn btn-clair" href="detail_objectif.php?id=<?= (int) $o['id'] ?>"><?= icone('gauche', 14) ?> Retour au détail</a>
</div>
<form class="carte carte-bord" method="post" action="modifier_objectif.php?id=<?= (int) $o['id'] ?>" novalidate data-controle style="max-width:760px">
  <?= champCsrf() ?>
  <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
  <?php require __DIR__ . '/_form_objectif.php'; ?>
  <div class="actions">
    <button class="btn btn-vert" type="submit"><?= icone('check') ?> Enregistrer</button>
    <a class="btn btn-clair" href="detail_objectif.php?id=<?= (int) $o['id'] ?>">Annuler</a>
  </div>
</form>
