<div class="entete"><div><h1>Mon objectif journalier</h1><p>Quantité que vous souhaitez boire chaque jour.</p></div></div>
<form class="carte carte-bord" style="max-width:520px" method="post" action="objectif.php" novalidate data-controle>
  <?= champCsrf() ?>
  <div class="champ <?= isset($erreurs['objectif']) ? 'erreur' : '' ?>">
    <label for="objectif">Objectif (ml) *</label>
    <input type="text" inputmode="numeric" id="objectif" name="objectif" value="<?= e($valeur) ?>"
           data-requis data-entier data-vmin="500" data-vmax="6000" data-label="L'objectif">
    <div class="aide">Entre 500 et 6000 ml.</div>
    <div class="actions" style="margin-top:6px">
      <?php foreach ([1500, 2000, 2500, 3000] as $o): ?>
        <button type="button" class="chip" onclick="document.getElementById('objectif').value=<?= $o ?>"><?= $o ?> ml</button>
      <?php endforeach; ?>
    </div>
    <?php if (isset($erreurs['objectif'])): ?><div class="msg-erreur"><?= e($erreurs['objectif']) ?></div><?php endif; ?>
  </div>
  <div class="actions">
    <button class="btn btn-vert" type="submit"><?= icone('check') ?> Enregistrer</button>
    <a class="btn btn-clair" href="index.php">Annuler</a>
  </div>
</form>
