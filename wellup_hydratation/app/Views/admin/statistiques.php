<?php
$total = $resume['total'];
$pc = fn($n) => $total ? round($n * 100 / $total, 1) : 0;
$a = $pc($resume['attente']); $b = $a + $pc($resume['acceptee']);
$maxType = max(1, ...array_map(fn($t) => (int) $t['volume'], $parType ?: [['volume' => 1]]));
$maxJour = max(1, ...array_values($semaine));
$traites = $resume['acceptee'] + $resume['refusee'];
?>
<div class="entete"><div><h1>Statistique de Consommation</h1><p>Répartition par état, par type de boisson et sur les 7 derniers jours.</p></div></div>

<div class="kpis">
  <div class="kpi fonce"><b><?= $total ?></b><span>Consommations</span></div>
  <div class="kpi"><b><?= number_format($resume['volume'] / 1000, 1, ',', ' ') ?> L</b><span>Volume total</span></div>
  <div class="kpi"><b><?= $total ? round($resume['volume'] / $total) : 0 ?> ml</b><span>Quantité moyenne par prise</span></div>
  <div class="kpi fonce"><b><?= $traites ? round($resume['acceptee'] * 100 / $traites) . ' %' : '—' ?></b><span>Taux d'acceptation</span></div>
</div>

<div class="grille-stats">
  <div class="carte">
    <h3>Par état de réponse</h3>
    <div style="position:relative;width:170px;margin:10px auto 16px">
      <div class="donut" style="background:<?= $total ? "conic-gradient(#e0a43a 0 {$a}%, var(--vert-fonce) {$a}% {$b}%, var(--rouge) {$b}% 100%)" : 'var(--vert-clair)' ?>"></div>
      <div class="donut-centre"><div><?= $total ?><small>consommations</small></div></div>
    </div>
    <div class="table-wrap"><table class="tab">
      <thead><tr><th>État</th><th class="num">Nombre</th><th class="num">%</th></tr></thead>
      <tbody>
        <tr><td><span class="legende"><span><i style="background:#e0a43a"></i>En attente</span></span></td><td class="num"><?= $resume['attente'] ?></td><td class="num"><?= $pc($resume['attente']) ?></td></tr>
        <tr><td><span class="legende"><span><i class="seg-atteint"></i>Acceptée</span></span></td><td class="num"><?= $resume['acceptee'] ?></td><td class="num"><?= $pc($resume['acceptee']) ?></td></tr>
        <tr><td><span class="legende"><span><i style="background:var(--rouge)"></i>Refusée</span></span></td><td class="num"><?= $resume['refusee'] ?></td><td class="num"><?= $pc($resume['refusee']) ?></td></tr>
      </tbody>
    </table></div>
  </div>

  <div class="carte">
    <h3>Quantité par type de boisson</h3>
    <div class="barres-h">
      <?php if (!$parType): ?><p class="muted">Aucune donnée.</p><?php endif; ?>
      <?php foreach ($parType as $t): ?>
        <div class="ligne"><span><?= e(RegleHydratation::boisson($t['type_boisson'])) ?></span>
          <div class="piste" title="<?= (int) $t['nb'] ?> prise(s)"><i class="seg-atteint" style="width:<?= round($t['volume'] * 100 / $maxType) ?>%"></i></div>
          <b style="font-size:.8rem"><?= (int) $t['volume'] ?></b></div>
      <?php endforeach; ?>
    </div>
    <p class="muted petit">En ml · survolez une barre pour voir le nombre de prises.</p>
  </div>

  <div class="carte">
    <h3>Volume des 7 derniers jours</h3>
    <div class="colonnes"><?php foreach ($semaine as $d => $v): ?><div class="col"><b><?= $v ?></b><i style="height:<?= round($v * 100 / $maxJour) ?>%"></i></div><?php endforeach; ?></div>
    <div class="mois-lab"><?php foreach (array_keys($semaine) as $d): ?><span><?= date('d/m', strtotime($d)) ?></span><?php endforeach; ?></div>
  </div>

  <div class="carte">
    <h3>Patients les plus actifs</h3>
    <?php if (!$classement): ?><p class="muted">Aucune donnée.</p><?php else: ?>
      <div class="table-wrap"><table class="tab">
        <thead><tr><th>#</th><th>Patient</th><th class="num">Prises</th><th class="num">Volume</th></tr></thead>
        <tbody><?php foreach ($classement as $i => $c): ?>
          <tr><td><?= $i + 1 ?></td><td><?= e($c['utilisateur']) ?></td><td class="num"><?= (int) $c['nb'] ?></td><td class="num"><b><?= (int) $c['volume'] ?> ml</b></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
</div>
