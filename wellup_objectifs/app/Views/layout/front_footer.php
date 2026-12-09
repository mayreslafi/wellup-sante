</main>
<footer class="pied"><?= logo() ?> &nbsp;·&nbsp; Module 05 — Gestion des objectifs &nbsp;·&nbsp; <?= date('Y') ?></footer>
<script src="../../assets/js/controle.js?v=1"></script>
<script>
// Confirmation avant toute action destructrice (formulaires marqués data-confirm).
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) ev.preventDefault(); });
});
</script>
</body>
</html>
