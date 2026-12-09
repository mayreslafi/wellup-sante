<?php
$t = strtotime($debut);
$prec = date('Y-m', strtotime('-1 month', $t));
$suiv = date('Y-m', strtotime('+1 month', $t));
$decalage = (int) date('N', $t) - 1;
$nbJours = (int) date('t', $t);
$auj = date('Y-m-d');
?>
<div class="entete">
  <div><h1>Calendrier</h1><p>Total bu chaque jour par rapport à votre objectif de <?= $objectif ?> ml · objectif atteint <b><?= $atteints ?></b> jour(s) ce mois-ci.</p></div>
  <div class="actions" style="align-items:center">
    <a class="btn btn-clair btn-sm" href="?mois=<?= $prec ?>" aria-label="Mois précédent"><?= icone('gauche', 14) ?></a>
    <b style="font-size:1.15rem;color:var(--vert-fonce);min-width:150px;text-align:center"><?= ucfirst(MOIS_FR[(int) date('n', $t)]) ?> <?= date('Y', $t) ?></b>
    <a class="btn btn-clair btn-sm" href="?mois=<?= $suiv ?>" aria-label="Mois suivant"><?= icone('droite', 14) ?></a>
    <a class="btn btn-contour btn-sm" href="calendrier.php">Aujourd'hui</a>
  </div>
</div>
<div class="legende" style="margin-bottom:10px">
  <span><i style="background:var(--vert-fonce)"></i>Objectif atteint</span>
  <span><i style="background:var(--vert)"></i>≥ 50 %</span>
  <span><i style="background:var(--orange-clair);border:1px solid var(--orange)"></i>&lt; 50 %</span>
</div>
<div class="carte" style="padding:10px;overflow-x:auto">
  <table class="cal">
    <thead><tr><?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j): ?><th><?= $j ?></th><?php endforeach; ?></tr></thead>
    <tbody><tr>
      <?php
      for ($i = 0; $i < $decalage; $i++) echo '<td class="hors"></td>';
      for ($j = 1; $j <= $nbJours; $j++):
          $date = $mois . '-' . str_pad((string) $j, 2, '0', STR_PAD_LEFT);
          if (($j + $decalage - 1) % 7 === 0 && $j > 1) echo '</tr><tr>';
          $info = $jours[$date] ?? null;
      ?>
        <td class="<?= $date === $auj ? 'auj' : '' ?>">
          <div class="jour"><?= $j ?></div>
          <?php if ($info): $pc = RegleHydratation::pourcentage($info['total'], $objectif);
              $cls = $pc >= 100 ? 'evt-fin' : ($pc >= 50 ? 'evt-moyen' : 'evt-etape'); ?>
            <a class="evt <?= $cls ?>" href="consommations.php?date=<?= $date ?>" title="<?= $info['nb'] ?> prise(s) — <?= $info['total'] ?> ml">
              <?= $info['total'] ?> ml · <?= $pc ?>%</a>
            <span class="muted" style="font-size:.7rem"><?= $info['nb'] ?> prise(s)</span>
          <?php endif; ?>
        </td>
      <?php endfor;
      $reste = (7 - ($decalage + $nbJours) % 7) % 7;
      for ($i = 0; $i < $reste; $i++) echo '<td class="hors"></td>';
      ?>
    </tr></tbody>
  </table>
</div>
<p class="muted petit">Cliquez sur un jour pour voir ses consommations.</p>
