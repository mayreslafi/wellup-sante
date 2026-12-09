<div class="entete">
  <div><h1>Modifier la réponse RE-<?= (int) $r['id_reponse'] ?></h1>
    <p>Consommation CO-<?= (int) $r['id_consommation'] ?> de <?= e($r['utilisateur']) ?> : <?= (int) $r['quantite'] ?> ml de <?= e(mb_strtolower(RegleHydratation::boisson($r['type_boisson']))) ?>, le <?= dateFr($r['date_consommation']) ?> à <?= heure($r['heure_consommation']) ?></p></div>
  <a class="btn btn-clair" href="reponses.php"><?= icone('gauche', 14) ?> Réponses</a>
</div>
<div class="carte carte-bord" style="max-width:760px">
  <?php require __DIR__ . '/_suggestion.php'; ?>
  <form id="formReponse" method="post" action="modifier_reponse.php?id=<?= (int) $r['id_reponse'] ?>" novalidate data-controle>
    <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $r['id_reponse'] ?>">
    <?php require __DIR__ . '/_form_reponse.php'; ?>
    <div class="actions">
      <button class="btn btn-vert" type="submit"><?= icone('check') ?> Enregistrer</button>
      <a class="btn btn-clair" href="reponses.php">Annuler</a>
    </div>
  </form>
</div>
