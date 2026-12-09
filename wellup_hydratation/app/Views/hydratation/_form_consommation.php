<?php
/* Champs communs ajouter / modifier (attend $d, $erreurs) */
$err = fn($c) => isset($erreurs[$c]) ? '<div class="msg-erreur">' . e($erreurs[$c]) . '</div>' : '';
$cls = fn($c) => isset($erreurs[$c]) ? 'champ erreur' : 'champ';
?>
<div class="<?= $cls('quantite') ?>">
  <label for="quantite">Quantité (ml) *</label>
  <input type="text" inputmode="numeric" id="quantite" name="quantite" value="<?= e($d['quantite']) ?>" placeholder="Ex. : 250"
         data-requis data-entier data-vmin="1" data-vmax="2000" data-label="La quantité">
  <div class="aide">Entre 1 et 2000 ml par prise · 10 000 ml maximum par jour.</div>
  <div class="actions" style="margin-top:6px">
    <?php foreach ([150, 250, 330, 500] as $q): ?>
      <button type="button" class="chip" data-quantite="<?= $q ?>">+ <?= $q ?> ml</button>
    <?php endforeach; ?>
  </div>
  <?= $err('quantite') ?>
</div>
<div class="grille-2">
  <div class="<?= $cls('date_consommation') ?>">
    <label for="date_consommation">Date *</label>
    <input type="date" id="date_consommation" name="date_consommation" value="<?= e($d['date_consommation']) ?>" max="<?= date('Y-m-d') ?>"
           data-requis data-date data-pas-futur data-label="La date">
    <?= $err('date_consommation') ?>
  </div>
  <div class="<?= $cls('heure_consommation') ?>">
    <label for="heure_consommation">Heure *</label>
    <input type="time" id="heure_consommation" name="heure_consommation" value="<?= e($d['heure_consommation']) ?>"
           data-requis data-heure data-heure-de="date_consommation" data-label="L'heure">
    <?= $err('heure_consommation') ?>
  </div>
</div>
<div class="<?= $cls('type_boisson') ?>">
  <label for="type_boisson">Type de boisson *</label>
  <select id="type_boisson" name="type_boisson" data-requis data-label="Le type de boisson">
    <?php foreach (RegleHydratation::BOISSONS as $k => $lib): ?>
      <option value="<?= $k ?>" <?= $d['type_boisson'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
    <?php endforeach; ?>
  </select>
  <?= $err('type_boisson') ?>
</div>
<div class="<?= $cls('remarque') ?>">
  <label for="remarque">Remarque <span class="muted">(facultatif)</span></label>
  <textarea id="remarque" name="remarque" maxlength="255" data-max="255" data-label="La remarque" placeholder="Ex. : après le sport"><?= e($d['remarque'] ?? '') ?></textarea>
  <?= $err('remarque') ?>
</div>
