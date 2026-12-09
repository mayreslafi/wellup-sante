<?php /* Champs de réponse (attend $v, $erreurs) */ ?>
<div class="champ <?= isset($erreurs['statut']) ? 'erreur' : '' ?>">
  <label>Décision *</label>
  <div class="actions" style="margin-top:0">
    <?php foreach (RegleHydratation::STATUTS as $k => $lib): ?>
      <label class="choix"><input type="radio" name="statut" value="<?= $k ?>" <?= $v['statut'] === $k ? 'checked' : '' ?> data-choix data-label="La décision"> <?= e($lib) ?></label>
    <?php endforeach; ?>
  </div>
  <?php if (isset($erreurs['statut'])): ?><div class="msg-erreur"><?= e($erreurs['statut']) ?></div><?php endif; ?>
</div>
<div class="champ <?= isset($erreurs['message']) ? 'erreur' : '' ?>">
  <label for="message">Message au patient *</label>
  <textarea id="message" name="message" maxlength="500" data-requis data-min="2" data-max="500" data-label="Le message"><?= e($v['message']) ?></textarea>
  <div class="aide">Entre 2 et 500 caractères.</div>
  <?php if (isset($erreurs['message'])): ?><div class="msg-erreur"><?= e($erreurs['message']) ?></div><?php endif; ?>
</div>
