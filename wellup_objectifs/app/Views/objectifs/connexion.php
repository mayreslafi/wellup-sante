<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion — WellUp</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=6">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="auth">
  <div class="auth-gauche">
    <a href="index.php" style="text-decoration:none"><?= logo('grand clair') ?></a>
    <h1>Gestion des objectifs</h1>
    <p>Créez vos objectifs bien-être, découpez-les en étapes et suivez votre progression jour après jour.</p>
  </div>
  <div class="auth-droite">
    <form class="auth-form" method="post" action="connexion.php" novalidate data-controle>
      <div class="carte">
        <h2>Connexion</h2>
        <?php if (!empty($flash)): ?><div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <?php if ($erreur): ?><div class="flash flash-erreur"><?= e($erreur) ?></div><?php endif; ?>
        <?= champCsrf() ?>
        <div class="champ"><label for="email">Adresse e-mail</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" data-requis data-email data-label="L&#39;adresse e-mail" autocomplete="username" autofocus></div>
        <div class="champ"><label for="mdp">Mot de passe</label>
          <input type="password" id="mdp" name="mot_de_passe" autocomplete="current-password" data-requis data-label="Le mot de passe"></div>
        <button class="btn btn-vert" type="submit" style="width:100%;justify-content:center">Se connecter</button>
        <p class="muted petit" style="text-align:center;margin-bottom:0">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
      </div>
      <p style="text-align:center"><a class="petit" href="index.php"><?= icone('gauche', 12) ?> Retour à l'accueil</a></p>
    </form>
  </div>
</div>
<script src="../../assets/js/controle.js?v=1"></script>
</body>
</html>
