<div class="entete"><div><h1>Tableau de bord</h1><p>Vue d'ensemble du module Gestion des objectifs.</p></div>
  <a class="btn btn-vert" href="statistiques.php"><?= icone('stats') ?> Statistiques détaillées</a></div>

<div class="kpis">
  <div class="kpi"><b><?= $nbUtilisateurs ?></b><span>Utilisateurs inscrits</span></div>
  <div class="kpi fonce"><b><?= $resume['total'] ?></b><span>Objectifs créés</span></div>
  <div class="kpi"><b><?= $resume['en_cours'] ?></b><span>En cours</span></div>
  <div class="kpi fonce"><b><?= $resume['atteint'] ?></b><span>Atteints</span></div>
  <div class="kpi gris"><b><?= $resume['abandonne'] ?></b><span>Abandonnés</span></div>
  <div class="kpi rouge"><b><?= $resume['en_retard'] ?></b><span>En retard</span></div>
  <div class="kpi"><b><?= $nbCategories ?></b><span>Catégories</span></div>
</div>

<div class="grille-stats" style="margin-bottom:20px">
  <div class="carte carte-bord rouge">
    <h3><?= icone('alerte') ?> Objectifs en retard (<?= count($retards) ?>)</h3>
    <?php if (!$retards): ?><p class="muted petit">Aucun objectif en retard.</p><?php else: ?>
      <div class="table-wrap"><table class="tab"><thead><tr><th>Objectif</th><th>Utilisateur</th><th>Échéance</th></tr></thead><tbody>
      <?php foreach ($retards as $r): ?><tr><td><a href="voir_objectif.php?id=<?= (int) $r['id'] ?>"><?= e($r['titre']) ?></a></td><td><?= e($r['user_nom']) ?></td>
        <td><span class="badge badge-retard"><?= dateFr($r['date_fin']) ?> · +<?= (int) $r['jours'] ?> j</span></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </div>
  <div class="carte carte-bord" style="border-left-color:var(--orange)">
    <h3><?= icone('stop') ?> Inactifs depuis 7 jours (<?= count($inactifs) ?>)</h3>
    <?php if (!$inactifs): ?><p class="muted petit">Tous les objectifs en cours ont une activité récente.</p><?php else: ?>
      <div class="table-wrap"><table class="tab"><thead><tr><th>Objectif</th><th>Utilisateur</th><th>Dernière activité</th></tr></thead><tbody>
      <?php foreach ($inactifs as $r): ?><tr><td><a href="voir_objectif.php?id=<?= (int) $r['id'] ?>"><?= e($r['titre']) ?></a></td><td><?= e($r['user_nom']) ?></td>
        <td><?= $r['derniere_activite'] ? dateFr($r['derniere_activite']) : '—' ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </div>
</div>

<div class="grille-stats" style="grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)">
  <div class="carte">
    <div class="entete" style="margin-bottom:8px"><h3 style="margin:0">Derniers objectifs</h3><a class="btn btn-clair btn-sm" href="admin_objectifs.php">Tout voir</a></div>
    <?php if (!$derniers): ?><p class="muted">Aucun objectif pour le moment.</p><?php else: ?>
      <div class="table-wrap"><table class="tab">
        <thead><tr><th>Objectif</th><th>Utilisateur</th><th>Progression</th><th>Statut</th></tr></thead>
        <tbody><?php foreach ($derniers as $o): ?>
          <tr><td><a href="voir_objectif.php?id=<?= (int) $o['id'] ?>"><?= e($o['titre']) ?></a></td><td><?= e($o['user_nom']) ?></td>
              <td><div class="mini-barre"><?= barre((int) $o['progression'], $o['statut']) ?><b><?= (int) $o['progression'] ?>%</b></div></td>
              <td><?= badgeStatut($o['statut']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
  <div class="carte">
    <div class="entete" style="margin-bottom:8px"><h3 style="margin:0">Objectifs par catégorie</h3><a class="btn btn-clair btn-sm" href="categories.php">Gérer</a></div>
    <?php $max = max(1, ...array_map(fn($c) => (int) $c['total'], $parCategorie ?: [['total' => 1]])); ?>
    <div class="barres-h">
      <?php foreach ($parCategorie as $c): ?>
        <div class="ligne"><span><?= e($c['nom']) ?></span>
          <div class="piste"><i class="seg-atteint" style="width:<?= round($c['total'] * 100 / $max) ?>%"></i></div><b><?= (int) $c['total'] ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
