<div class="entete">
  <div>
    <a href="consommations.php" class="petit" style="text-decoration:none"><?= icone('gauche', 13) ?> Consommations</a>
    <h1 style="margin-top:6px">CO-<?= (int) $c['id_consommation'] ?> · <?= (int) $c['quantite'] ?> ml</h1>
    <div class="obj-meta"><?= badgeStatut($c['statut']) ?>
      <span><?= icone('utilisateur', 13) ?> <?= e($c['utilisateur']) ?></span>
      <span><?= icone('calendrier', 13) ?> <?= dateFr($c['date_consommation']) ?> à <?= heure($c['heure_consommation']) ?></span>
      <span class="badge badge-cat"><?= e(RegleHydratation::boisson($c['type_boisson'])) ?></span></div>
  </div>
  <form class="inline" method="post" action="supprimer_consommation.php" data-confirm="Supprimer cette consommation et sa réponse ?">
    <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id_consommation'] ?>">
    <button class="btn btn-rouge" type="submit"><?= icone('corbeille', 14) ?> Supprimer</button>
  </form>
</div>

<div class="detail">
  <section class="carte" id="repondre">
    <?php if ($c['id_reponse']): ?>
      <h2>Réponse envoyée</h2>
      <p><?= badgeStatut($c['statut']) ?> <span class="muted petit">le <?= dateFr($c['date_reponse']) ?> à <?= substr($c['date_reponse'], 11, 5) ?></span></p>
      <blockquote class="citation">« <?= e($c['message']) ?> »</blockquote>
      <a class="btn btn-contour" href="modifier_reponse.php?id=<?= (int) $c['id_reponse'] ?>"><?= icone('crayon', 14) ?> Modifier la réponse</a>
    <?php else: ?>
      <h2>Répondre au patient</h2>
      <?php require __DIR__ . '/_suggestion.php'; ?>
      <form id="formReponse" method="post" action="voir_consommation.php?id=<?= (int) $c['id_consommation'] ?>" novalidate data-controle>
        <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id_consommation'] ?>">
        <?php require __DIR__ . '/_form_reponse.php'; ?>
        <button class="btn btn-vert" type="submit"><?= icone('repondre') ?> Envoyer la réponse</button>
      </form>
    <?php endif; ?>
  </section>
  <aside class="carte">
    <h3>Informations</h3>
    <table class="tab"><tbody>
      <tr><td class="muted">Patient</td><td><b><?= e($c['utilisateur']) ?></b></td></tr>
      <tr><td class="muted">Quantité</td><td><?= (int) $c['quantite'] ?> ml</td></tr>
      <tr><td class="muted">Boisson</td><td><?= e(RegleHydratation::boisson($c['type_boisson'])) ?></td></tr>
      <tr><td class="muted">Total du jour</td><td><b><?= $totalJour ?> ml</b></td></tr>
      <tr><td class="muted">Remarque</td><td><?= $c['remarque'] ? e($c['remarque']) : '—' ?></td></tr>
    </tbody></table>
  </aside>
</div>
