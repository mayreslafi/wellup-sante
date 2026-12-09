<?php
/* Champs communs ajouter / modifier (attend $d, $erreurs, $categories) */
$err = fn($c) => isset($erreurs[$c]) ? '<div class="msg-erreur">' . e($erreurs[$c]) . '</div>' : '';
$cls = fn($c) => isset($erreurs[$c]) ? 'champ erreur' : 'champ';
?>
<div class="<?= $cls('titre') ?>">
  <label for="titre">Titre de l'objectif *</label>
  <input type="text" id="titre" name="titre" maxlength="150" data-requis data-min="3" data-max="150" data-label="Le titre" value="<?= e($d['titre']) ?>" placeholder="Ex. : Dormir 8 heures par nuit">
  <div class="aide">Entre 3 et 150 caractères. Deux objectifs « en cours » ne peuvent pas avoir le même titre.</div>
  <?= $err('titre') ?>
</div>
<div class="<?= $cls('categorie_id') ?>">
  <label for="categorie_id">Catégorie *</label>
  <select id="categorie_id" name="categorie_id" data-requis data-label="La catégorie">
    <option value="">— Choisir —</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= (int) $d['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $err('categorie_id') ?>
</div>
<div class="grille-2">
  <div class="<?= $cls('date_debut') ?>">
    <label for="date_debut">Date de début *</label>
    <input type="date" id="date_debut" name="date_debut" value="<?= e($d['date_debut']) ?>" data-requis data-date data-label="La date de début">
    <?= $err('date_debut') ?>
  </div>
  <div class="<?= $cls('date_fin') ?>">
    <label for="date_fin">Date de fin *</label>
    <input type="date" id="date_fin" name="date_fin" value="<?= e($d['date_fin']) ?>" data-requis data-apres="date_debut" <?= empty($d['id']) ? 'data-pas-passe' : '' ?> data-label="La date de fin">
    <div class="aide">Doit être après la date de début.</div>
    <?= $err('date_fin') ?>
  </div>
</div>
<div class="<?= $cls('description') ?>">
  <label for="description">Description <span class="muted">(facultatif)</span></label>
  <textarea id="description" name="description" maxlength="2000" data-max="2000" data-label="La description" placeholder="Pourquoi cet objectif ? Comment allez-vous l'atteindre ?"><?= e($d['description'] ?? '') ?></textarea>
  <?= $err('description') ?>
</div>
