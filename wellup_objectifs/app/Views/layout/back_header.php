<?php
$courant = basename($_SERVER['SCRIPT_NAME'], '.php');
$actifPour = ['voir_objectif' => 'admin_objectifs', 'ajouter_categorie' => 'categories', 'modifier_categorie' => 'categories'];
$actif = $actifPour[$courant] ?? $courant;
$menu = [
    'index'           => ['Tableau de bord', 'accueil'],
    'admin_objectifs' => ['Tous les objectifs', 'cible'],
    'categories'      => ['Catégories', 'tag'],
    'statistiques'    => ['Statistiques', 'stats'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titrePage ?? 'Administration') ?> — WellUp Admin</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=6">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<div class="admin">
  <aside class="side">
    <a href="index.php" style="padding:0;background:none"><?= logo('clair') ?></a>
    <div class="titre-side">ADMIN PANEL</div>
    <?php foreach ($menu as $p => [$lib, $ico]): ?>
      <a href="<?= $p ?>.php" class="<?= $actif === $p ? 'actif' : '' ?>"><?= icone($ico, 18) ?> <?= e($lib) ?></a>
    <?php endforeach; ?>
    <div class="titre-side">ACTIONS</div>
    <a href="ajouter_categorie.php"><?= icone('plus', 18) ?> Nouvelle catégorie</a>
    <a href="export_csv.php"><?= icone('export', 18) ?> Exporter (CSV)</a>
    <div class="bas">
      <a href="deconnexion.php"><?= icone('sortie', 18) ?> Déconnexion</a>
    </div>
  </aside>
  <div class="admin-main">
    <div class="topbar">
      <div class="fil">Module 05 · <b style="color:var(--vert-fonce)"><?= e($titrePage ?? '') ?></b></div>
      <div class="nav-user"><span class="avatar">A</span> <?= e($_SESSION['admin']['nom'] ?? 'Admin') ?></div>
    </div>
    <div class="admin-contenu">
<?php if (!empty($flash)): ?>
      <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
