<?php
$t = strtotime($debut);
$prec = date('Y-m', strtotime('-1 month', $t));
$suiv = date('Y-m', strtotime('+1 month', $t));
$decalage = (int) date('N', $t) - 1;          // lundi = 0
$nbJours = (int) date('t', $t);
$auj = date('Y-m-d');
?>
<div class="entete">
  <div><h1>Calendrier</h1><p>Débuts, échéances d'objectifs et dates limites des étapes.</p></div>
  <div class="actions" style="align-items:center">
    <a class="btn btn-clair btn-sm" href="?mois=<?= $prec ?>"><?= icone('gauche', 14) ?></a>
    <b style="font-size:1.15rem;color:var(--vert-fonce);min-width:150px;text-align:center"><?= ucfirst(MOIS_FR[(int) date('n', $t)]) ?> <?= date('Y', $t) ?></b>
    <a class="btn btn-clair btn-sm" href="?mois=<?= $suiv ?>"><?= icone('droite', 14) ?></a>
    <a class="btn btn-contour btn-sm" href="calendrier.php">Aujourd'hui</a>
  </div>
</div>

<div class="legende" style="margin-bottom:10px">
  <span><i class="evt-debut" style="background:var(--vert-clair)"></i>Début d'objectif</span>
  <span><i style="background:var(--vert-fonce)"></i>Échéance d'objectif</span>
  <span><i style="background:var(--orange-clair);border:1px solid var(--orange)"></i>Étape à faire</span>
  <span><i style="background:#e9efeb"></i>Étape terminée</span>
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
      ?>
        <td class="<?= $date === $auj ? 'auj' : '' ?>">
          <div class="jour"><?= $j ?></div>
          <?php foreach ($jours[$date] ?? [] as $ev):
              $cls = $ev['type'] === 'etape' ? ($ev['statut'] === 'fait' ? 'evt-fait' : 'evt-etape') : 'evt-' . $ev['type'];
              $info = $ev['type'] === 'etape' ? 'Étape de « ' . $ev['objectif'] . ' »' : ($ev['type'] === 'fin' ? 'Échéance' : 'Début'); ?>
            <a class="evt <?= $cls ?>" href="detail_objectif.php?id=<?= (int) $ev['id'] ?>" title="<?= e($info . ' : ' . $ev['titre']) ?>">
              <?= $ev['type'] === 'fin' ? '⚑ ' : ($ev['type'] === 'debut' ? '▸ ' : '• ') ?><?= e($ev['titre']) ?></a>
          <?php endforeach; ?>
        </td>
      <?php endfor;
      $reste = (7 - ($decalage + $nbJours) % 7) % 7;
      for ($i = 0; $i < $reste; $i++) echo '<td class="hors"></td>';
      ?>
    </tr></tbody>
  </table>
</div>

<div class="carte">
  <h3>Objectifs actifs ce mois-ci (<?= count($actifs) ?>)</h3>
  <?php if (!$actifs): ?><p class="muted">Aucun objectif sur cette période.</p><?php else: ?>
    <div class="table-wrap"><table class="tab">
      <thead><tr><th>Objectif</th><th>Catégorie</th><th>Début</th><th>Fin</th><th>Statut</th></tr></thead>
      <tbody>
      <?php foreach ($actifs as $a): ?>
        <tr><td><a href="detail_objectif.php?id=<?= (int) $a['id'] ?>"><?= e($a['titre']) ?></a></td><td><?= e($a['categorie']) ?></td>
            <td><?= dateFr($a['date_debut']) ?></td><td><?= dateFr($a['date_fin']) ?></td><td><?= badgeStatut($a['statut']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
