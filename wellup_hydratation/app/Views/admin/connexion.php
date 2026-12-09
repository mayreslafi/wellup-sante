<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion administrateur — WellUp Hydratation</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=1">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="auth">
  <div class="auth-gauche" style="background:var(--vert-fonce)">
    <?= logo('grand clair') ?>
    <span class="pastille" style="background:#fff;color:var(--vert-fonce);align-self:flex-start">ADMIN PANEL</span>
    <h1>Suivi de l'hydratation</h1>
    <p>Espace administrateur : consommations de tous les patients, réponses et statistiques.</p>
  </div>
  <div class="auth-droite">
    <form class="auth-form" method="post" action="connexion.php" novalidate data-controle>
      <div class="carte carte-bord">
        <h2>Connexion administrateur</h2>
        <?php if (!empty($flash)): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($erreur): ?><div class="flash flash-erreur"><?= e($erreur) ?></div><?php endif; ?>
        <?= champCsrf() ?>
        <div class="champ"><label for="login">Identifiant</label>
          <input type="text" id="login" name="login" value="<?= e($login) ?>" autocomplete="username" autofocus data-requis data-label="L'identifiant"></div>
        <div class="champ"><label for="mdp">Mot de passe</label>
          <input type="password" id="mdp" name="mot_de_passe" autocomplete="current-password" data-requis data-label="Le mot de passe"></div>
        <button class="btn btn-vert" type="submit" style="width:100%;justify-content:center">Se connecter</button>
      </div>
    </form>
  </div>
</div>
<script src="../../assets/js/controle.js?v=1"></script>
</body>
</html>
