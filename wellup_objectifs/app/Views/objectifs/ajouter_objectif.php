<div class="entete">
  <div><h1>Nouvel objectif</h1><p>Définissez votre objectif puis découpez-le en petites étapes.</p></div>
  <a class="btn btn-clair" href="objectifs.php"><?= icone('gauche', 14) ?> Mes objectifs</a>
</div>

<div class="detail">
  <form class="carte carte-bord" method="post" action="ajouter_objectif.php" novalidate data-controle>
    <?= champCsrf() ?>
    <?php require __DIR__ . '/_form_objectif.php'; ?>

    <div class="champ <?= isset($erreurs['etapes']) ? 'erreur' : '' ?>">
      <label>Étapes <span class="muted">(facultatif — vous pourrez en ajouter ensuite, 10 maximum)</span></label>
      <div id="etapes">
        <?php $vals = $etapesSaisies ?: ['', '', '']; foreach ($vals as $i => $t): ?>
          <div class="etape-champ"><input type="text" name="etapes[]" maxlength="150" value="<?= e($t) ?>" placeholder="Étape <?= $i + 1 ?>" style="margin-bottom:8px" data-min="3" data-max="150" data-label="L'étape"></div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn btn-clair btn-sm" id="plusEtape"><?= icone('plus', 14) ?> Ajouter une étape</button>
      <?= isset($erreurs['etapes']) ? '<div class="msg-erreur">' . e($erreurs['etapes']) . '</div>' : '' ?>
    </div>

    <div class="actions">
      <button class="btn btn-vert" type="submit"><?= icone('check') ?> Créer l'objectif</button>
      <a class="btn btn-clair" href="objectifs.php">Annuler</a>
    </div>
  </form>

  <aside class="carte">
    <h3><?= icone('drapeau') ?> Règles</h3>
    <ul class="muted petit" style="padding-left:18px;margin:0">
      <li>Titre de 3 à 150 caractères.</li>
      <li>La date de fin est après la date de début.</li>
      <li>Pas deux objectifs « en cours » avec le même titre.</li>
      <li>10 étapes maximum par objectif.</li>
      <li>Quand toutes les étapes sont cochées, l'objectif passe automatiquement à « Atteint ».</li>
      <li>Un objectif atteint ou abandonné ne peut plus être modifié.</li>
    </ul>
  </aside>
</div>
<script>
document.getElementById('plusEtape').addEventListener('click', function () {
  var box = document.getElementById('etapes'), n = box.querySelectorAll('input').length;
  if (n >= <?= RegleObjectif::MAX_ETAPES ?>) { alert('Maximum <?= RegleObjectif::MAX_ETAPES ?> étapes par objectif.'); return; }
  var i = document.createElement('input');
  i.type = 'text'; i.name = 'etapes[]'; i.maxLength = 150; i.placeholder = 'Étape ' + (n + 1); i.style.marginBottom = '8px';
  i.dataset.min = '3'; i.dataset.max = '150'; i.dataset.label = "L'étape";
  var w = document.createElement('div'); w.className = 'etape-champ'; w.appendChild(i);
  box.appendChild(w); i.focus();
});
</script>
