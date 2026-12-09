<div class="entete">
  <div><h1>Nouvelle consommation</h1><p>Enregistrez ce que vous venez de boire.</p></div>
  <a class="btn btn-clair" href="consommations.php"><?= icone('gauche', 14) ?> Mes consommations</a>
</div>
<div class="detail">
  <form class="carte carte-bord" method="post" action="ajouter_consommation.php" novalidate data-controle>
    <?= champCsrf() ?>
    <?php require __DIR__ . '/_form_consommation.php'; ?>
    <div class="actions">
      <button class="btn btn-vert" type="submit"><?= icone('check') ?> Ajouter la consommation</button>
      <a class="btn btn-clair" href="consommations.php">Annuler</a>
    </div>
  </form>
  <aside class="carte">
    <h3><?= icone('ampoule') ?> Règles</h3>
    <ul class="muted petit" style="padding-left:18px;margin:0">
      <li>Quantité entre 1 et 2000 ml par prise.</li>
      <li>10 000 ml maximum enregistrés par jour.</li>
      <li>Pas de date ni d'heure dans le futur.</li>
      <li>Le médecin accepte ou refuse chaque prise avec un message.</li>
      <li>Une consommation qui a reçu une réponse ne peut plus être modifiée.</li>
    </ul>
  </aside>
</div>
