<?php /* Métier avancé n°2 : réponse suggérée (attend $suggestion) */ ?>
<div class="suggestion-box">
  <div class="entete" style="margin-bottom:6px">
    <h3 style="margin:0"><?= icone('ampoule') ?> Réponse suggérée</h3>
    <span class="badge badge-cat">Règle : <?= e($suggestion['regle']) ?></span>
  </div>
  <p style="margin:6px 0"><?= badgeStatut($suggestion['statut']) ?> « <?= e($suggestion['message']) ?> »</p>
  <button type="button" class="btn btn-clair btn-sm" id="appliquerSuggestion"
          data-statut="<?= e($suggestion['statut']) ?>" data-message="<?= e($suggestion['message']) ?>">
    <?= icone('check', 14) ?> Utiliser la suggestion</button>
  <span class="muted petit">L'administrateur garde la décision : il peut modifier le texte avant d'envoyer.</span>
</div>
<script>
document.getElementById('appliquerSuggestion').addEventListener('click', function () {
  var f = document.getElementById('formReponse');
  f.querySelector('input[name=statut][value=' + this.dataset.statut + ']').checked = true;
  f.message.value = this.dataset.message;
  f.message.focus();
});
</script>
