<?php
$courant = basename($_SERVER['SCRIPT_NAME'], '.php');
$u = $_SESSION['user'] ?? null;
$liens = [
    'index'            => ['Accueil', 'accueil'],
    'objectifs'        => ['Mes objectifs', 'cible'],
    'ajouter_objectif' => ['Nouvel objectif', 'plus'],
    'calendrier'       => ['Calendrier', 'calendrier'],
];
$actifPour = ['detail_objectif' => 'objectifs', 'modifier_objectif' => 'objectifs'];
$actif = $actifPour[$courant] ?? $courant;
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titrePage ?? 'Mes objectifs') ?> — WellUp</title>
<link rel="stylesheet" href="../../assets/css/wellup.css?v=6">
<link rel="icon" href="../../assets/img/favicon.svg" type="image/svg+xml">
</head>
<body>
<header class="nav">
  <div class="nav-in">
    <a href="index.php" style="text-decoration:none"><?= logo() ?></a>
    <nav class="nav-liens" aria-label="Navigation principale">
      <?php foreach ($liens as $p => [$lib, $ico]): ?>
        <a href="<?= $p ?>.php" class="<?= $actif === $p ? 'actif' : '' ?>"><?= icone($ico) ?> <?= e($lib) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="nav-user">
      <?php if ($u): $nbA = count($alertes ?? []); ?>
        <details class="cloche">
          <summary class="btn btn-clair btn-ico" title="Notifications" aria-label="Notifications (<?= $nbA ?>)">
            <svg class="ico" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            <?php if ($nbA): ?><span class="pastille-nb"><?= $nbA ?></span><?php endif; ?>
          </summary>
          <div class="cloche-liste">
            <b>Notifications</b>
            <?php if (!$nbA): ?><p class="muted petit">Rien à signaler : aucune échéance proche.</p><?php endif; ?>
            <?php foreach ($alertes ?? [] as $al):
                $j = (int) (new DateTime('today'))->diff(new DateTime($al['date_ref']))->format('%r%a');
                $quand = $j < 0 ? 'en retard de ' . (-$j) . ' j' : ($j === 0 ? "aujourd'hui" : 'dans ' . $j . ' j'); ?>
              <a href="detail_objectif.php?id=<?= (int) $al['id'] ?>" class="<?= $j < 0 ? 'retard' : '' ?>">
                <?= $al['type'] === 'objectif' ? '⚑ Échéance' : '• Étape' ?> <?= e($quand) ?><br>
                <strong><?= e($al['titre']) ?></strong><?php if ($al['objectif']): ?> <span class="muted">— <?= e($al['objectif']) ?></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        </details>
        <span class="avatar" title="<?= e($u['email']) ?>"><?= e(mb_strtoupper(mb_substr($u['nom'], 0, 1))) ?></span>
        <span><?= e($u['nom']) ?></span>
        <a class="btn btn-clair btn-sm" href="deconnexion.php"><?= icone('sortie', 14) ?> Déconnexion</a>
      <?php else: ?>
        <a class="btn btn-contour btn-sm" href="connexion.php">Se connecter</a>
        <a class="btn btn-vert btn-sm" href="inscription.php">Créer un compte</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="page">
<?php if (!empty($flash)): ?>
  <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
