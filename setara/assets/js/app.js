/* Utilitas UI umum SETARA (toast, toggle lihat PIN) */
(function () {
  window.setaraToast = function (msg, type) {
    var box = document.getElementById('toastBox');
    if (!box) return;
    box.textContent = msg;
    box.className = 'toast' + (type ? ' ' + type : '');
    box.hidden = false;
    clearTimeout(window._toastTimer);
    window._toastTimer = setTimeout(function () {
      box.hidden = true;
    }, 3200);
  };

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-toggle-pin]');
    if (!btn) return;
    var targetId = btn.getAttribute('data-toggle-pin');
    var input = document.getElementById(targetId);
    if (!input) return;
    if (input.type === 'password') {
      input.type = 'text';
      btn.setAttribute('aria-label', 'Sembunyikan PIN');
      btn.textContent = '🙈';
    } else {
      input.type = 'password';
      btn.setAttribute('aria-label', 'Tampilkan PIN');
      btn.textContent = '👁️';
    }
  });
})();
