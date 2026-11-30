// SIFARTI - small UI helpers
document.addEventListener('submit', function (ev) {
  var f = ev.target;
  var msg = f.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
  if (f.classList.contains('needs-validation') && !f.checkValidity()) {
    ev.preventDefault(); ev.stopPropagation();
  }
  f.classList.add('was-validated');
});
// Date range helper: end date min follows start date
document.querySelectorAll('[data-start]').forEach(function (start) {
  var end = document.querySelector(start.getAttribute('data-start'));
  if (!end) return;
  start.addEventListener('change', function () { end.min = start.value; if (end.value && end.value < start.value) end.value = start.value; });
});
