<section class="hero">
  <div>
    <span class="pastille">MODULE 02</span>
    <h1>Buvez mieux.<br>Suivez chaque verre.</h1>
    <p>Enregistrez vos consommations (eau, thé, tisane…), suivez votre objectif journalier
       et recevez la réponse du médecin sur chaque prise.</p>
    <div class="actions">
      <?php if ($patient): ?>
        <a class="btn btn-blanc" href="consommations.php"><?= icone('goutte') ?> Explorer mes consommations</a>
        <a class="btn btn-contour" style="border-color:#fff;color:#fff" href="ajouter_consommation.php"><?= icone('plus') ?> Ajouter une consommation</a>
      <?php else: ?>
        <a class="btn btn-blanc" href="connexion.php"><?= icone('utilisateur') ?> Se connecter</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-carte" style="text-align:center">
    <?php if ($bilan): ?>
      <b>Aujourd'hui</b>
      <div class="anneau" style="--p:<?= min(100, $bilan['pourcentage']) ?>;margin:14px auto;background:conic-gradient(#9be2b6 calc(var(--p)*1%),rgba(255,255,255,.2) 0)" data-label="<?= $bilan['pourcentage'] ?>%"></div>
      <div><?= $bilan['total'] ?> / <?= $bilan['objectif'] ?> ml · <b><?= e($bilan['statut']['libelle']) ?></b></div>
      <div class="petit" style="color:#dff3e6;margin-top:4px"><?= $bilan['restant'] ? 'Encore ' . $bilan['restant'] . ' ml à boire' : 'Objectif atteint 🎉' ?></div>
    <?php else: ?>
      <b>Exemple</b>
      <div class="anneau" style="--p:60;margin:14px auto;background:conic-gradient(#9be2b6 60%,rgba(255,255,255,.2) 0)" data-label="60%"></div>
      <div>1200 / 2000 ml · En bonne voie</div>
    <?php endif; ?>
  </div>
</section>

<?php if ($patient): ?>
  <h2 style="margin-top:30px">Bonjour <?= e($patient['nom']) ?> 👋</h2>
  <div class="kpis">
    <div class="kpi"><b><?= $resume['total'] ?></b><span>Consommations enregistrées</span></div>
    <div class="kpi fonce"><b><?= number_format($resume['volume'] / 1000, 1, ',', ' ') ?> L</b><span>Volume total</span></div>
    <div class="kpi"><b><?= $resume['attente'] ?></b><span>En attente de réponse</span></div>
    <div class="kpi fonce"><b><?= $resume['acceptee'] ?></b><span>Acceptées</span></div>
    <div class="kpi rouge"><b><?= $resume['refusee'] ?></b><span>Refusées</span></div>
  </div>

  <div class="grille-stats">
    <div class="carte">
      <h3>Mes 7 derniers jours</h3>
      <?php $max = max($patient['objectif'], ...array_values(array_map(fn($j) => $j["total"], $semaine ?: [["total" => 0]]))); ?>
      <div class="colonnes">
        <?php for ($i = 6; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i days")); $t = $semaine[$d]['total'] ?? 0; ?>
          <div class="col" title="<?= dateFr($d) ?> : <?= $t ?> ml"><b><?= $t ?></b>
            <i style="height:<?= round($t * 100 / $max) ?>%;<?= $t >= $patient['objectif'] ? '' : 'background:linear-gradient(180deg,#9fd5b2,#5fb47f)' ?>"></i></div>
        <?php endfor; ?>
      </div>
      <div class="mois-lab"><?php for ($i = 6; $i >= 0; $i--): ?><span><?= date('d/m', strtotime("-$i days")) ?></span><?php endfor; ?></div>
      <p class="muted petit">Barres foncées = objectif de <?= (int) $patient['objectif'] ?> ml atteint.</p>
    </div>
    <div class="carte">
      <div class="entete" style="margin-bottom:8px"><h3 style="margin:0">Dernières consommations</h3><a class="btn btn-clair btn-sm" href="consommations.php">Tout voir</a></div>
      <?php if (!$dernieres): ?>
        <p class="muted">Aucune consommation. <a href="ajouter_consommation.php">Ajoutez votre premier verre</a>.</p>
      <?php else: foreach ($dernieres as $c): ?>
        <a class="ligne-conso" href="detail_consommation.php?id=<?= (int) $c['id_consommation'] ?>">
          <span><?= icone('goutte') ?> <b><?= (int) $c['quantite'] ?> ml</b> · <?= e(RegleHydratation::boisson($c['type_boisson'])) ?></span>
          <span class="muted petit"><?= dateFr($c['date_consommation']) ?> <?= heure($c['heure_consommation']) ?></span>
          <?= badgeStatut($c['statut']) ?>
        </a>
      <?php endforeach; endif; ?>
    </div>
  </div>
<?php endif; ?>

<h2 style="margin-top:34px">Processus</h2>
<div class="processus">
  <div class="pas"><b>1</b><h3>Objectif</h3><p class="muted petit">Fixez votre objectif journalier (500 à 6000 ml).</p></div>
  <div class="pas"><b>2</b><h3>Enregistrer</h3><p class="muted petit">Ajoutez chaque prise : quantité, heure, type de boisson.</p></div>
  <div class="pas"><b>3</b><h3>Suivre</h3><p class="muted petit">Progression du jour, calendrier et rappels 🔔.</p></div>
  <div class="pas"><b>4</b><h3>Réponse</h3><p class="muted petit">Le médecin accepte ou refuse chaque prise avec un conseil.</p></div>
</div>
