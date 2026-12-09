<?php
$err = fn($c) => isset($erreurs[$c]) ? '<div class="msg-erreur">' . e($erreurs[$c]) . '</div>' : '';
$cls = fn($c) => isset($erreurs[$c]) ? 'champ erreur' : 'champ';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Créer un compte — WellUp</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=6">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="auth">
  <div class="auth-gauche">
    <a href="index.php" style="text-decoration:none"><?= logo('grand clair') ?></a>
    <h1>Rejoignez WellUp</h1>
    <p>Un compte vous permet de garder vos objectifs, vos étapes et votre historique de progression.</p>
  </div>
  <div class="auth-droite">
    <form class="auth-form" method="post" action="inscription.php" novalidate data-controle>
      <div class="carte">
        <h2>Créer un compte</h2>
        <?php if (!empty($flash)): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?= champCsrf() ?>
        <div class="<?= $cls('nom') ?>"><label for="nom">Nom complet</label>
          <input type="text" id="nom" name="nom" maxlength="80" data-requis data-min="2" data-max="80" data-nom data-label="Le nom" value="<?= e($v['nom']) ?>" autofocus><?= $err('nom') ?></div>
        <div class="<?= $cls('email') ?>"><label for="email">Adresse e-mail</label>
          <input type="email" id="email" name="email" maxlength="150" data-requis data-email data-label="L'adresse e-mail" value="<?= e($v['email']) ?>" autocomplete="username"><?= $err('email') ?></div>
        <div class="<?= $cls('mot_de_passe') ?>"><label for="mdp">Mot de passe</label>
          <input type="password" id="mdp" name="mot_de_passe" autocomplete="new-password" data-requis data-mdp data-label="Le mot de passe">
          <div class="aide">8 caractères minimum, au moins une lettre et un chiffre.</div><?= $err('mot_de_passe') ?></div>
        <div class="<?= $cls('confirmation') ?>"><label for="conf">Confirmer le mot de passe</label>
          <input type="password" id="conf" name="confirmation" autocomplete="new-password" data-requis data-pareil="mot_de_passe" data-label="La confirmation"><?= $err('confirmation') ?></div>
        <button class="btn btn-vert" type="submit" style="width:100%;justify-content:center">Créer mon compte</button>
        <p class="muted petit" style="text-align:center;margin-bottom:0">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
      </div>
    </form>
  </div>
</div>
<script src="../../assets/js/controle.js?v=1"></script>
</body>
</html>
