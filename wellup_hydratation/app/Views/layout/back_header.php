<?php
$courant = basename($_SERVER['SCRIPT_NAME'], '.php');
$actifPour = ['voir_consommation' => 'consommations', 'modifier_reponse' => 'reponses'];
$actif = $actifPour[$courant] ?? $courant;
$menu = [
    'index'         => ['Tableau de bord', 'accueil'],
    'consommations' => ['Consommations', 'goutte'],
    'reponses'      => ['Réponses', 'message'],
    'statistiques'  => ['Statistiques', 'stats'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titrePage) ?> — WellUp Admin</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=1">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="admin">
  <aside class="side">
    <a href="index.php" style="padding:0;background:none"><?= logo('clair') ?></a>
    <div class="titre-side">ADMIN PANEL</div>
    <?php foreach ($menu as $page_ => [$lib, $ico]): ?>
      <a href="<?= $page_ ?>.php" class="<?= $actif === $page_ ? 'actif' : '' ?>"><?= icone($ico, 18) ?> <?= e($lib) ?></a>
    <?php endforeach; ?>
    <div class="titre-side">RACCOURCI</div>
    <a href="consommations.php?statut=attente"><?= icone('repondre', 18) ?> À répondre</a>
    <div class="bas">
      <a href="deconnexion.php"><?= icone('sortie', 18) ?> Déconnexion</a>
    </div>
  </aside>
  <div class="admin-main">
    <div class="topbar">
      <div class="fil">Module 02 · <b style="color:var(--vert-fonce)"><?= e($titrePage) ?></b></div>
      <div class="nav-user"><span class="avatar">A</span> Admin User</div>
    </div>
    <div class="admin-contenu">
<?php if (!empty($flash)): ?>
      <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
