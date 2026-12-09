<section class="hero">
  <div>
    <span class="pastille">MODULE 05</span>
    <h1>Fixez vos objectifs.<br>Avancez étape par étape.</h1>
    <p>Sommeil, nutrition, mental, habitudes… Créez un objectif, découpez-le en petites étapes,
       cochez-les au fil des jours et suivez votre progression en pourcentage.</p>
    <div class="actions">
      <?php if ($user): ?>
        <a class="btn btn-blanc" href="objectifs.php"><?= icone('cible') ?> Explorer mes objectifs</a>
        <a class="btn btn-contour" style="border-color:#fff;color:#fff" href="ajouter_objectif.php"><?= icone('plus') ?> Ajouter un objectif</a>
      <?php else: ?>
        <a class="btn btn-blanc" href="inscription.php"><?= icone('plus') ?> Créer un compte</a>
        <a class="btn btn-contour" style="border-color:#fff;color:#fff" href="connexion.php">Se connecter</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-carte" aria-hidden="true">
    <b>Exemple : Mieux dormir</b>
    <div class="etape-demo"><span class="coche ok"><?= icone('check', 13) ?></span> Coucher avant 23h</div>
    <div class="etape-demo"><span class="coche ok"><?= icone('check', 13) ?></span> Pas d'écran 30 min avant</div>
    <div class="etape-demo"><span class="coche"></span> 7 nuits de 8h</div>
    <div class="barre" style="background:rgba(255,255,255,.2);margin-top:10px"><span style="width:67%;background:#9be2b6"></span></div>
    <div class="petit" style="margin-top:6px;color:#dff3e6">67 % — 2 étapes sur 3</div>
  </div>
</section>

<?php if ($user && $resume): ?>
  <h2 style="margin-top:30px">Bonjour <?= e($user['nom']) ?> 👋</h2>
  <div class="kpis">
    <div class="kpi"><b><?= $resume['total'] ?></b><span>Objectifs au total</span></div>
    <div class="kpi"><b><?= $resume['en_cours'] ?></b><span>En cours</span></div>
    <div class="kpi fonce"><b><?= $resume['atteint'] ?></b><span>Atteints</span></div>
    <div class="kpi rouge"><b><?= $resume['en_retard'] ?></b><span>En retard</span></div>
    <div class="kpi"><b><?= $resume['progression_moyenne'] ?> %</b><span>Progression moyenne (en cours)</span></div>
    <div class="kpi fonce"><b><?= $resume['taux_reussite'] === null ? '—' : $resume['taux_reussite'] . ' %' ?></b><span>Taux de réussite</span></div>
  </div>

  <div class="carte jeu">
    <div class="jeu-niveau">
      <div class="anneau" style="--p:<?= $jeu['pct'] ?>" data-label="Niv. <?= $jeu['niveau'] ?>"></div>
      <div>
        <h3 style="margin:0">Niveau <?= $jeu['niveau'] ?> · <?= $jeu['points'] ?> points</h3>
        <p class="muted petit" style="margin:4px 0 8px">+<?= RegleObjectif::POINTS_ETAPE ?> pts par étape terminée, +<?= RegleObjectif::POINTS_ATTEINT ?> pts par objectif atteint.
          Encore <b><?= $jeu['reste'] ?> pts</b> pour le niveau <?= $jeu['niveau'] + 1 ?>.</p>
        <?= barre($jeu['pct']) ?>
      </div>
    </div>
    <div>
      <h3>Badges (<?= $jeu['obtenus'] ?>/<?= count($jeu['badges']) ?>)</h3>
      <div class="badges-jeu">
        <?php foreach ($jeu['badges'] as [$ico, $nom, $desc, $ok]): ?>
          <div class="badge-jeu <?= $ok ? 'ok' : '' ?>" title="<?= e($desc) ?>"><span><?= $ico ?></span><b><?= e($nom) ?></b><small><?= e($desc) ?></small></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="entete" style="margin-top:24px"><h2 style="margin:0">Prochaines échéances</h2><a href="objectifs.php" class="btn btn-clair btn-sm">Tout voir</a></div>
  <?php if (!$prochains): ?>
    <div class="carte vide">Aucun objectif en cours. <a href="ajouter_objectif.php">Créez votre premier objectif</a>.</div>
  <?php else: ?>
    <div class="grille-obj">
      <?php foreach ($prochains as $o): require __DIR__ . '/_carte_objectif.php'; endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<h2 style="margin-top:34px">Processus</h2>
<div class="processus">
  <div class="pas"><b>1</b><h3>Créer</h3><p class="muted petit">Un objectif clair, une catégorie et une période (début → fin).</p></div>
  <div class="pas"><b>2</b><h3>Découper</h3><p class="muted petit">Jusqu'à 10 petites étapes, avec une date limite si besoin.</p></div>
  <div class="pas"><b>3</b><h3>Cocher</h3><p class="muted petit">Chaque étape terminée fait monter la barre de progression.</p></div>
  <div class="pas"><b>4</b><h3>Atteindre</h3><p class="muted petit">100 % des étapes = objectif atteint automatiquement.</p></div>
</div>
