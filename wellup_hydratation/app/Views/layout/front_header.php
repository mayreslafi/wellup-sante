<?php
$courant = basename($_SERVER['SCRIPT_NAME'], '.php');
$pat = $_SESSION['patient'] ?? null;
$liens = [
    'index'                => ['Accueil', 'accueil'],
    'consommations'        => ['Mes consommations', 'goutte'],
    'ajouter_consommation' => ['Ajouter', 'plus'],
    'calendrier'           => ['Calendrier', 'calendrier'],
];
$actifPour = ['detail_consommation' => 'consommations', 'modifier_consommation' => 'consommations'];
$actif = $actifPour[$courant] ?? $courant;
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titrePage) ?> — WellUp Hydratation</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=1">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<header class="nav">
  <div class="nav-in">
    <a href="index.php" style="text-decoration:none"><?= logo() ?></a>
    <nav class="nav-liens" aria-label="Navigation principale">
      <?php foreach ($liens as $page_ => [$lib, $ico]): ?>
        <a href="<?= $page_ ?>.php" class="<?= $actif === $page_ ? 'actif' : '' ?>"><?= icone($ico) ?> <?= e($lib) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-user">
      <?php if ($pat): $nbA = count($alertes ?? []); ?>
        <details class="cloche">
          <summary class="btn btn-clair btn-ico" title="Notifications" aria-label="Notifications (<?= $nbA ?>)">
            <svg class="ico" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            <?php if ($nbA): ?><span class="pastille-nb"><?= $nbA ?></span><?php endif; ?>
          </summary>
          <div class="cloche-liste">
            <b>Notifications</b>
            <?php if (!$nbA): ?><p class="muted petit">Rien à signaler pour le moment.</p><?php endif; ?>
            <?php foreach ($alertes ?? [] as $al): ?>
              <a href="<?= e($al['lien']) ?>" class="notif-<?= e($al['type']) ?>"><?= e($al['texte']) ?></a>
            <?php endforeach; ?>
          </div>
        </details>
        <a href="objectif.php" class="btn btn-clair btn-sm" title="Changer mon objectif journalier"><?= icone('cible', 14) ?> <?= (int) $pat['objectif'] ?> ml</a>
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($pat['nom'], 0, 1))) ?></span>
        <span><?= e($pat['nom']) ?></span>
        <a class="btn btn-clair btn-sm" href="deconnexion.php"><?= icone('sortie', 14) ?> Déconnexion</a>
      <?php else: ?>
        <a class="btn btn-vert btn-sm" href="connexion.php">Se connecter</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="page">
<?php if (!empty($flash)): ?>
  <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
