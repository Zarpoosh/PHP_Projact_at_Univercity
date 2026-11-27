// بدون inline script (سازگار با CSP سخت‌گیرانه)
document.addEventListener('DOMContentLoaded', () => {
  // منوی موبایل
  document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelector(btn.dataset.toggle)?.classList.toggle('hidden');
    });
  });

  // تأیید حذف
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  // نمودارها: داده از سرور (data-chart)، ظاهر در همین‌جا
  if (!window.Chart) return;
  const palette = ['#6366f1', '#10b981', '#f43f5e', '#f59e0b', '#0ea5e9', '#8b5cf6', '#14b8a6', '#ef4444'];
  document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    let cfg;
    try { cfg = JSON.parse(canvas.dataset.chart); } catch { return; }
    const isPie = cfg.type === 'doughnut';
    const colors = isPie ? palette : ['#10b981', '#f43f5e'];
    cfg.datasets.forEach((ds, i) => {
      ds.backgroundColor = isPie ? palette : colors[i % colors.length];
    });
    new Chart(canvas, {
      type: cfg.type,
      data: { labels: cfg.labels, datasets: cfg.datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', rtl: true, labels: { font: { family: 'Tahoma' } } } },
        scales: isPie ? {} : { y: { beginAtZero: true } },
      },
    });
  });
});
