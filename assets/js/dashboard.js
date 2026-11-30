// Renders dashboard charts from window.DASH (data comes from MySQL via PHP).
(function () {
  if (!window.Chart || !window.DASH) return;
  var d = window.DASH;
  Chart.defaults.font.family = "'IBM Plex Sans Arabic', sans-serif";
  var palette = ['#4f46e5', '#14a79b', '#f59e0b', '#e11d48', '#64748b', '#0ea5e9'];
  new Chart(document.getElementById('chMonthly'), {
    type: 'bar',
    data: { labels: d.months, datasets: [{ label: 'الحجوزات', data: d.monthly, backgroundColor: '#4f46e5', borderRadius: 6 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  function doughnut(id, labels, data) {
    new Chart(document.getElementById(id), {
      type: 'doughnut',
      data: { labels: labels, datasets: [{ data: data, backgroundColor: palette, borderWidth: 2 }] },
      options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
  }
  doughnut('chStatus', d.sl, d.sd);
  doughnut('chType', d.tl, d.td);
})();
