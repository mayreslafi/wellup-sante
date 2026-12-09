<?php $pct = (int) $o['progression']; $ech = RegleObjectif::echeance($o); ?>
<div class="entete">
  <div>
    <a href="admin_objectifs.php" class="petit" style="text-decoration:none"><?= icone('gauche', 13) ?> Tous les objectifs</a>
    <h1 style="margin-top:6px">OB-<?= (int) $o['id'] ?> · <?= e($o['titre']) ?></h1>
    <div class="obj-meta"><?= badgeStatut($o['statut']) ?><span class="badge badge-cat"><?= e($o['categorie']) ?></span>
      <span><?= icone('utilisateur', 13) ?> <?= e($o['user_nom']) ?> (<?= e($o['user_email']) ?>)</span>
      <?php if ($ech): ?><span class="badge badge-<?= $ech[0] ?>"><?= e($ech[1]) ?></span><?php endif; ?></div>
  </div>
</div>
<div class="detail">
  <div class="carte">
    <h3>Étapes (<?= count($etapes) ?>/<?= RegleObjectif::MAX_ETAPES ?>)</h3>
    <?= barre($pct, $o['statut']) ?>
    <p class="muted petit"><?= (int) $o['nb_terminees'] ?> terminée(s) sur <?= (int) $o['nb_etapes'] ?> — <?= $pct ?> %</p>
    <?php if (!$etapes): ?><p class="muted">Aucune étape.</p><?php else: ?>
      <ul class="etapes">
        <?php foreach ($etapes as $et): $fait = (int) $et['est_terminee'] === 1; ?>
          <li class="etape <?= $fait ? 'fait' : '' ?>"><span class="case <?= $fait ? 'ok' : '' ?>"><?= $fait ? icone('check', 15) : '' ?></span>
            <span class="etape-titre"><?= e($et['titre']) ?></span>
            <?php if ($et['date_limite']): ?><span class="badge badge-ok"><?= dateFr($et['date_limite']) ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($o['description']): ?><h3 style="margin-top:18px">Description</h3><p style="white-space:pre-line"><?= e($o['description']) ?></p><?php endif; ?>
  </div>
  <aside>
    <div class="carte" style="text-align:center"><div class="anneau" style="--p:<?= $pct ?>;margin:auto" data-label="<?= $pct ?>%"></div>
      <p class="muted petit">Du <?= dateFr($o['date_debut']) ?> au <?= dateFr($o['date_fin']) ?><br>Créé le <?= dateFr($o['date_creation']) ?></p></div>
    <div class="carte"><h3>Journal de suivi</h3>
      <?php if (!$suivis): ?><p class="muted petit">Aucun suivi.</p><?php else: ?><ul class="journal">
        <?php foreach ($suivis as $s): ?><li><b><?= (int) $s['pourcentage'] ?> %</b> · <span class="muted"><?= dateFr($s['date_suivi']) ?></span><br><?= e($s['note']) ?></li><?php endforeach; ?>
      </ul><?php endif; ?></div>
  </aside>
</div>
