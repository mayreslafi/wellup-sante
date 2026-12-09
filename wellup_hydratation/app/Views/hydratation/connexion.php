<?php
$err = fn($c) => isset($erreurs[$c]) ? '<div class="msg-erreur">' . e($erreurs[$c]) . '</div>' : '';
$cls = fn($c) => isset($erreurs[$c]) ? 'champ erreur' : 'champ';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion — WellUp Hydratation</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=1">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="auth">
  <div class="auth-gauche">
    <a href="index.php" style="text-decoration:none"><?= logo('grand clair') ?></a>
    <h1>Suivi de l'hydratation</h1>
    <p>Enregistrez chaque verre, suivez votre objectif journalier et recevez l'avis du médecin sur vos consommations.</p>
  </div>
  <div class="auth-droite">
    <form class="auth-form" method="post" action="connexion.php" novalidate data-controle>
      <div class="carte">
        <h2>Connexion patient</h2>
        <?php if (!empty($flash)): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?= champCsrf() ?>
        <div class="<?= $cls('nom') ?>"><label for="nom">Votre nom</label>
          <input type="text" id="nom" name="nom" maxlength="50" value="<?= e($v['nom']) ?>" autofocus
                 data-requis data-min="2" data-max="50" data-nom data-label="Le nom"><?= $err('nom') ?></div>
        <div class="<?= $cls('objectif') ?>"><label for="objectif">Objectif journalier (ml)</label>
          <input type="text" inputmode="numeric" id="objectif" name="objectif" value="<?= e($v['objectif']) ?>"
                 data-requis data-entier data-vmin="500" data-vmax="6000" data-label="L'objectif">
          <div class="aide">Entre 500 et 6000 ml (2000 ml conseillés pour un adulte).</div><?= $err('objectif') ?></div>
        <button class="btn btn-vert" type="submit" style="width:100%;justify-content:center">Se connecter</button>
      </div>
      <p style="text-align:center"><a class="petit" href="index.php"><?= icone('gauche', 12) ?> Retour à l'accueil</a></p>
    </form>
  </div>
</div>
<script src="../../assets/js/controle.js?v=1"></script>
</body>
</html>
