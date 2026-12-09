<?php
$modifiable = RegleObjectif::estModifiable($o);
$ech = RegleObjectif::echeance($o);
$pct = (int) $o['progression'];
$plein = (int) $o['nb_etapes'] >= RegleObjectif::MAX_ETAPES;
?>
<div class="entete">
  <div>
    <a href="objectifs.php" class="petit" style="text-decoration:none"><?= icone('gauche', 13) ?> Mes objectifs</a>
    <h1 style="margin-top:6px"><?= e($o['titre']) ?></h1>
    <div class="obj-meta">
      <?= badgeStatut($o['statut']) ?>
      <span class="badge badge-cat"><?= icone('tag', 12) ?> <?= e($o['categorie']) ?></span>
      <span><?= icone('calendrier', 13) ?> <?= dateFr($o['date_debut']) ?> → <?= dateFr($o['date_fin']) ?></span>
      <?php if ($ech): ?><span class="badge badge-<?= $ech[0] ?>"><?= e($ech[1]) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="actions">
    <button class="btn btn-clair" type="button" onclick="window.print()"><?= icone('export', 14) ?> Imprimer / PDF</button>
    <form class="inline" method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" data-confirm="Relancer cet objectif ? Une copie démarrera aujourd'hui avec les mêmes étapes, non cochées.">
      <?= champCsrf() ?><input type="hidden" name="action" value="dupliquer">
      <button class="btn btn-clair" type="submit"><?= icone('plus', 14) ?> Relancer</button>
    </form>
    <?php if ($modifiable): ?>
      <a class="btn btn-contour" href="modifier_objectif.php?id=<?= (int) $o['id'] ?>"><?= icone('crayon', 14) ?> Modifier</a>
      <form class="inline" method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" data-confirm="Abandonner cet objectif ? Il ne pourra plus être modifié.">
        <?= champCsrf() ?><input type="hidden" name="action" value="abandonner">
        <button class="btn btn-clair" type="submit"><?= icone('stop', 14) ?> Abandonner</button>
      </form>
    <?php endif; ?>
    <form class="inline" method="post" action="supprimer_objectif.php" data-confirm="Supprimer définitivement cet objectif et ses étapes ?">
      <?= champCsrf() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
      <button class="btn btn-rouge" type="submit"><?= icone('corbeille', 14) ?> Supprimer</button>
    </form>
  </div>
</div>

<div class="detail">
  <section class="carte">
    <?php if (!$modifiable): ?>
      <div class="verrou"><?= icone('check') ?> Objectif <?= e(mb_strtolower(RegleObjectif::STATUTS[$o['statut']])) ?> : il est verrouillé et ne peut plus être modifié.</div>
    <?php endif; ?>
    <div class="entete" style="margin-bottom:12px">
      <h2 style="margin:0">Étapes <span class="muted petit">(<?= (int) $o['nb_etapes'] ?> / <?= RegleObjectif::MAX_ETAPES ?>)</span></h2>
      <b style="color:var(--vert-fonce)"><?= $pct ?> %</b>
    </div>
    <?= barre($pct, $o['statut']) ?>
    <p class="muted petit"><?= (int) $o['nb_terminees'] ?> étape(s) terminée(s) sur <?= (int) $o['nb_etapes'] ?> — progression = terminées ÷ total × 100</p>

    <?php if (!$etapes): ?>
      <div class="vide">Aucune étape pour l'instant. Découpez votre objectif en petites actions concrètes.</div>
    <?php else: ?>
      <ul class="etapes">
        <?php foreach ($etapes as $et): $fait = (int) $et['est_terminee'] === 1; ?>
          <li class="etape <?= $fait ? 'fait' : '' ?>">
            <form method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" class="inline">
              <?= champCsrf() ?><input type="hidden" name="action" value="cocher"><input type="hidden" name="etape_id" value="<?= (int) $et['id'] ?>">
              <button type="submit" class="case <?= $fait ? 'ok' : '' ?>" <?= $modifiable ? '' : 'disabled' ?>
                      aria-label="<?= $fait ? 'Décocher' : 'Cocher' ?> l'étape <?= e($et['titre']) ?>"><?= $fait ? icone('check', 15) : '' ?></button>
            </form>
            <span class="etape-titre"><?= e($et['titre']) ?></span>
            <?php if ($et['date_limite']):
                $retard = !$fait && $et['date_limite'] < date('Y-m-d'); ?>
              <span class="badge <?= $retard ? 'badge-retard' : 'badge-ok' ?>"><?= icone('calendrier', 12) ?> <?= dateFr($et['date_limite']) ?></span>
            <?php endif; ?>
            <?php if ($modifiable): ?>
              <details>
                <summary class="btn btn-clair btn-ico" title="Modifier l'étape"><?= icone('crayon', 14) ?></summary>
                <form class="edition" method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" novalidate data-controle>
                  <?= champCsrf() ?><input type="hidden" name="action" value="modifier_etape"><input type="hidden" name="etape_id" value="<?= (int) $et['id'] ?>">
                  <div class="champ"><label>Titre</label><input type="text" name="titre" maxlength="150" value="<?= e($et['titre']) ?>" data-requis data-min="3" data-max="150" data-label="Le titre de l'étape"></div>
                  <div class="champ"><label>Date limite</label><input type="date" name="date_limite" value="<?= e($et['date_limite']) ?>" data-entre data-label="La date limite" min="<?= e($o['date_debut']) ?>" max="<?= e($o['date_fin']) ?>"></div>
                  <button class="btn btn-vert btn-sm" type="submit">Enregistrer</button>
                </form>
              </details>
              <form method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" class="inline" data-confirm="Supprimer cette étape ?">
                <?= champCsrf() ?><input type="hidden" name="action" value="supprimer_etape"><input type="hidden" name="etape_id" value="<?= (int) $et['id'] ?>">
                <button class="btn btn-rouge btn-ico" type="submit" title="Supprimer l'étape"><?= icone('corbeille', 14) ?></button>
              </form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <?php if ($modifiable && !$plein && $suggestions): ?>
      <h3 style="margin-top:20px">Suggestions pour « <?= e($o['categorie']) ?> »</h3>
      <div class="suggestions">
        <?php foreach ($suggestions as $s): ?>
          <form class="inline" method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>">
            <?= champCsrf() ?><input type="hidden" name="action" value="ajouter_etape"><input type="hidden" name="titre" value="<?= e($s) ?>"><input type="hidden" name="date_limite" value="">
            <button class="chip" type="submit" title="Ajouter cette étape">+ <?= e($s) ?></button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($modifiable): ?>
      <h3 style="margin-top:20px">Ajouter une étape</h3>
      <?php if ($plein): ?>
        <div class="verrou">Limite atteinte : 10 étapes maximum par objectif.</div>
      <?php else: ?>
        <form method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" novalidate data-controle>
          <?= champCsrf() ?><input type="hidden" name="action" value="ajouter_etape">
          <div class="grille-2" style="grid-template-columns:2fr 1fr auto;align-items:end">
            <div class="champ <?= isset($erreurs['titre']) ? 'erreur' : '' ?>" style="margin:0">
              <label for="et_titre">Titre de l'étape</label>
              <input type="text" id="et_titre" name="titre" maxlength="150" value="<?= e($saisie['titre']) ?>" data-requis data-min="3" data-max="150" data-label="Le titre de l'étape" placeholder="Ex. : Se coucher avant 23h">
            </div>
            <div class="champ <?= isset($erreurs['date_limite']) ? 'erreur' : '' ?>" style="margin:0">
              <label for="et_date">Date limite</label>
              <input type="date" id="et_date" name="date_limite" value="<?= e($saisie['date_limite']) ?>" data-entre data-label="La date limite" min="<?= e($o['date_debut']) ?>" max="<?= e($o['date_fin']) ?>">
            </div>
            <button class="btn btn-vert" type="submit"><?= icone('plus', 14) ?> Ajouter</button>
          </div>
          <?php foreach ($erreurs as $m): ?><div class="msg-erreur"><?= e($m) ?></div><?php endforeach; ?>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <aside>
    <div class="carte" style="text-align:center">
      <div class="anneau" style="--p:<?= $pct ?>;margin:auto" data-label="<?= $pct ?>%"></div>
      <p class="muted petit" style="margin-bottom:0">Progression de l'objectif</p>
    </div>
    <?php if ($o['description']): ?>
      <div class="carte"><h3>Description</h3><p style="margin:0;white-space:pre-line"><?= e($o['description']) ?></p></div>
    <?php endif; ?>
    <div class="carte">
      <h3><?= icone('liste') ?> Journal de suivi</h3>
      <?php if ($modifiable): ?>
        <form method="post" action="detail_objectif.php?id=<?= (int) $o['id'] ?>" style="display:flex;gap:8px;margin-bottom:14px;align-items:flex-start" novalidate data-controle>
          <?= champCsrf() ?><input type="hidden" name="action" value="note">
          <div class="champ" style="flex:1;margin:0"><input type="text" name="note" maxlength="255" data-requis data-min="3" data-max="255" data-label="La note" placeholder="Ajouter une note (ressenti, difficulté…)"></div>
          <button class="btn btn-vert btn-ico" type="submit" title="Ajouter la note"><?= icone('plus', 15) ?></button>
        </form>
      <?php endif; ?>
      <?php if (!$suivis): ?><p class="muted petit">Aucun suivi.</p><?php else: ?>
        <ul class="journal">
          <?php foreach ($suivis as $s): ?>
            <li><b><?= (int) $s['pourcentage'] ?> %</b> · <span class="muted"><?= dateFr($s['date_suivi']) ?></span><br><?= e($s['note']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </aside>
</div>
