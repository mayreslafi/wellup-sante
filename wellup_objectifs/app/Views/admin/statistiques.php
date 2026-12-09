<?php
$total = max(0, $resume['total']);
$pc = fn($n) => $total ? round($n * 100 / $total, 1) : 0;
$a = $pc($resume['en_cours']); $b = $a + $pc($resume['atteint']);
$maxCat = max(1, ...array_map(fn($c) => (int) $c['total'], $parCategorie ?: [['total' => 1]]));
$maxMois = max(1, ...array_values($parMois));
?>
<div class="entete"><div><h1>Statistiques</h1><p>Nombre d'objectifs par catégorie et par statut.</p></div>
  <a class="btn btn-vert" href="export_csv.php"><?= icone('export') ?> Exporter les données</a></div>

<div class="kpis">
  <div class="kpi fonce"><b><?= $resume['total'] ?></b><span>Objectifs</span></div>
  <div class="kpi"><b><?= $resume['progression_moyenne'] ?> %</b><span>Progression moyenne (en cours)</span></div>
  <div class="kpi fonce"><b><?= $resume['taux_reussite'] === null ? '—' : $resume['taux_reussite'] . ' %' ?></b><span>Taux de réussite (atteints / terminés)</span></div>
  <div class="kpi rouge"><b><?= $resume['en_retard'] ?></b><span>En retard</span></div>
</div>

<div class="grille-stats">
  <div class="carte">
    <h3>Par statut</h3>
    <div style="position:relative;width:170px;margin:10px auto 16px">
      <div class="donut" style="background:<?= $total ? "conic-gradient(var(--vert) 0 {$a}%, var(--vert-fonce) {$a}% {$b}%, #b9c2bc {$b}% 100%)" : 'var(--vert-clair)' ?>"></div>
      <div class="donut-centre"><div><?= $total ?><small>objectifs</small></div></div>
    </div>
    <div class="table-wrap"><table class="tab">
      <thead><tr><th>Statut</th><th class="num">Nombre</th><th class="num">%</th></tr></thead>
      <tbody>
        <tr><td><span class="legende"><span><i class="seg-en_cours"></i>En cours</span></span></td><td class="num"><?= $resume['en_cours'] ?></td><td class="num"><?= $pc($resume['en_cours']) ?></td></tr>
        <tr><td><span class="legende"><span><i class="seg-atteint"></i>Atteint</span></span></td><td class="num"><?= $resume['atteint'] ?></td><td class="num"><?= $pc($resume['atteint']) ?></td></tr>
        <tr><td><span class="legende"><span><i class="seg-abandonne"></i>Abandonné</span></span></td><td class="num"><?= $resume['abandonne'] ?></td><td class="num"><?= $pc($resume['abandonne']) ?></td></tr>
      </tbody>
    </table></div>
  </div>

  <div class="carte">
    <h3>Par catégorie (détail par statut)</h3>
    <div class="legende" style="margin-bottom:6px"><span><i class="seg-en_cours"></i>En cours</span><span><i class="seg-atteint"></i>Atteint</span><span><i class="seg-abandonne"></i>Abandonné</span></div>
    <div class="barres-h">
      <?php foreach ($parCategorie as $c): ?>
        <div class="ligne"><span><?= e($c['nom']) ?></span>
          <div class="piste" title="<?= (int) $c['en_cours'] ?> en cours, <?= (int) $c['atteint'] ?> atteint(s), <?= (int) $c['abandonne'] ?> abandonné(s)">
            <?php foreach (['en_cours', 'atteint', 'abandonne'] as $s): if ($c[$s] > 0): ?>
              <i class="seg-<?= $s ?>" style="width:<?= round($c[$s] * 100 / $maxCat, 2) ?>%"></i>
            <?php endif; endforeach; ?>
          </div><b><?= (int) $c['total'] ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="carte">
    <h3>Objectifs créés — 6 derniers mois</h3>
    <div class="colonnes">
      <?php foreach ($parMois as $m => $n): ?>
        <div class="col"><b><?= $n ?></b><i style="height:<?= round($n * 100 / $maxMois) ?>%"></i></div>
      <?php endforeach; ?>
    </div>
    <div class="mois-lab"><?php foreach (array_keys($parMois) as $m): ?><span><?= mb_substr(MOIS_FR[(int) substr($m, 5)], 0, 4) ?></span><?php endforeach; ?></div>
  </div>

  <div class="carte">
    <h3>Utilisateurs les plus assidus</h3>
    <?php if (!$classement): ?><p class="muted">Aucune donnée.</p><?php else: ?>
      <div class="table-wrap"><table class="tab">
        <thead><tr><th>#</th><th>Utilisateur</th><th class="num">Objectifs</th><th class="num">Atteints</th></tr></thead>
        <tbody><?php foreach ($classement as $i => $c): ?>
          <tr><td><?= $i + 1 ?></td><td><?= e($c['nom']) ?></td><td class="num"><?= (int) $c['total'] ?></td><td class="num"><b><?= (int) $c['atteints'] ?></b></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
</div>
