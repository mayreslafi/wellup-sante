<div class="entete"><div><h1>Tableau de bord</h1><p>Vue d'ensemble du suivi de l'hydratation.</p></div>
  <a class="btn btn-vert" href="consommations.php?statut=attente"><?= icone('repondre') ?> Répondre aux consommations en attente</a></div>

<div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
  <div class="kpi"><b><?= $resume['patients'] ?></b><span>Patients</span></div>
  <div class="kpi fonce"><b><?= $resume['total'] ?></b><span>Consommations</span></div>
  <div class="kpi"><b><?= number_format($resume['volume'] / 1000, 1, ',', ' ') ?> L</b><span>Volume total</span></div>
  <div class="kpi rouge" style="border-left-color:var(--orange)"><b><?= $resume['attente'] ?></b><span>En attente</span></div>
  <div class="kpi fonce"><b><?= $resume['acceptee'] ?></b><span>Acceptées</span></div>
  <div class="kpi rouge"><b><?= $resume['refusee'] ?></b><span>Refusées</span></div>
</div>

<div class="grille-stats" style="grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)">
  <div class="carte">
    <div class="entete" style="margin-bottom:8px"><h3 style="margin:0">À répondre (<?= $resume['attente'] ?>)</h3><a class="btn btn-clair btn-sm" href="consommations.php?statut=attente">Tout voir</a></div>
    <?php if (!$enAttente): ?><p class="muted">Aucune consommation en attente 🎉</p><?php else: ?>
      <div class="table-wrap"><table class="tab">
        <thead><tr><th>ID</th><th>Patient</th><th>Quantité</th><th>Date</th><th></th></tr></thead>
        <tbody><?php foreach ($enAttente as $c): ?>
          <tr><td><b>CO-<?= (int) $c['id_consommation'] ?></b></td><td><?= e($c['utilisateur']) ?></td><td><?= (int) $c['quantite'] ?> ml</td>
              <td class="petit"><?= dateFr($c['date_consommation']) ?> <?= heure($c['heure_consommation']) ?></td>
              <td><a class="btn btn-vert btn-sm" href="voir_consommation.php?id=<?= (int) $c['id_consommation'] ?>"><?= icone('repondre', 14) ?> Répondre</a></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
  <div class="carte">
    <h3>Volume des 7 derniers jours</h3>
    <?php $max = max(1, ...array_values($semaine)); ?>
    <div class="colonnes"><?php foreach ($semaine as $d => $v): ?><div class="col" title="<?= dateFr($d) ?>"><b><?= $v ?></b><i style="height:<?= round($v * 100 / $max) ?>%"></i></div><?php endforeach; ?></div>
    <div class="mois-lab"><?php foreach (array_keys($semaine) as $d): ?><span><?= date('d/m', strtotime($d)) ?></span><?php endforeach; ?></div>
  </div>
</div>
