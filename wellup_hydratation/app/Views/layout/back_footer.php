    </div>
  </div>
</div>
<script src="../../assets/js/controle.js?v=1"></script>
<script>
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) ev.preventDefault(); });
});
</script>
</body>
</html>
