<div class="entete">
  <div><h1>Modifier la consommation</h1><p><?= (int) $c['quantite'] ?> ml du <?= dateFr($c['date_consommation']) ?></p></div>
  <a class="btn btn-clair" href="detail_consommation.php?id=<?= (int) $c['id_consommation'] ?>"><?= icone('gauche', 14) ?> Retour au détail</a>
</div>
<form class="carte carte-bord" method="post" action="modifier_consommation.php?id=<?= (int) $c['id_consommation'] ?>" novalidate data-controle style="max-width:760px">
  <?= champCsrf() ?>
  <input type="hidden" name="id" value="<?= (int) $c['id_consommation'] ?>">
  <?php require __DIR__ . '/_form_consommation.php'; ?>
  <div class="actions">
    <button class="btn btn-vert" type="submit"><?= icone('check') ?> Enregistrer</button>
    <a class="btn btn-clair" href="detail_consommation.php?id=<?= (int) $c['id_consommation'] ?>">Annuler</a>
  </div>
</form>
