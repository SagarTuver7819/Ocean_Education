// Confirm dangerous actions
document.addEventListener('submit', function (e) {
  var msg = e.target.getAttribute('data-confirm');
  if (msg && !confirm(msg)) e.preventDefault();
});

// Instant table filter: <input data-filter="#tableId">
document.querySelectorAll('[data-filter]').forEach(function (inp) {
  inp.addEventListener('input', function () {
    var term = inp.value.toLowerCase();
    document.querySelectorAll(inp.dataset.filter + ' tbody tr').forEach(function (tr) {
      tr.style.display = tr.textContent.toLowerCase().indexOf(term) > -1 ? '' : 'none';
    });
  });
});

// Image preview: <input type=file data-preview="#img">
document.querySelectorAll('[data-preview]').forEach(function (inp) {
  inp.addEventListener('change', function () {
    var img = document.querySelector(inp.dataset.preview);
    if (img && inp.files[0]) img.src = URL.createObjectURL(inp.files[0]);
  });
});


// ===== Toast notifications =====
window.toast = function (type, msg, ms) {
  var box = document.getElementById('toastBox');
  if (!box) { box = document.createElement('div'); box.id = 'toastBox'; document.body.appendChild(box); }
  var cfg = {
    success: ['bi-check-circle-fill', 'Success'], danger: ['bi-x-octagon-fill', 'Error'],
    info: ['bi-info-circle-fill', 'Info'], warning: ['bi-exclamation-triangle-fill', 'Warning']
  }[type] || ['bi-info-circle-fill', 'Info'];
  var t = document.createElement('div');
  t.className = 'toast toast-' + type;
  t.innerHTML = '<i class="bi ' + cfg[0] + ' ti"></i><div class="tb"><b>' + cfg[1] + '</b><span></span></div>' +
    '<button class="tx" aria-label="Close"><i class="bi bi-x-lg"></i></button><div class="tbar"></div>';
  t.querySelector('span').textContent = msg;
  ms = ms || (type === 'danger' ? 6000 : 4000);
  t.querySelector('.tbar').style.animationDuration = ms + 'ms';
  var close = function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 300); };
  t.querySelector('.tx').onclick = close;
  var timer = setTimeout(close, ms);
  t.onmouseenter = function () { clearTimeout(timer); t.classList.add('hold'); };
  t.onmouseleave = function () { t.classList.remove('hold'); timer = setTimeout(close, 2000); };
  box.appendChild(t);
};
(window.__toasts || []).forEach(function (f, i) { setTimeout(function () { toast(f.type, f.msg); }, i * 150); });

// ===== Sidebar toggle =====
(function () {
  var btn = document.getElementById('sbToggle');
  if (!btn) return;
  btn.addEventListener('click', function () {
    if (window.innerWidth <= 860) {
      document.body.classList.toggle('nav-open');
    } else {
      var c = document.body.classList.toggle('sb-collapsed');
      localStorage.setItem('sb', c ? '1' : '0');
    }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.body.classList.remove('nav-open'); });
  document.querySelectorAll('.sidebar .nav-link').forEach(function (a) {
    a.addEventListener('click', function () { document.body.classList.remove('nav-open'); });
  });
})();

// ===== Dynamic sizes from data attributes (no inline CSS in markup) =====
document.querySelectorAll('[data-w]').forEach(function (el) { el.style.width = el.dataset.w + '%'; });
document.querySelectorAll('[data-h]').forEach(function (el) { el.style.height = el.dataset.h + 'px'; });
document.querySelectorAll('[data-pct]').forEach(function (el) { el.style.setProperty('--pct', el.dataset.pct); });
