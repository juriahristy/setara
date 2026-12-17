/* Notifikasi antrean non-suara: polling tiap 5 detik, getar + kedip + teks besar saat dipanggil */
(function () {
  var vibrated = false;

  document.addEventListener('DOMContentLoaded', function () {
    var box = document.getElementById('antreanLiveBox');
    if (!box) return;

    var idAntrean = box.getAttribute('data-antrean-id') || '';
    var base = (window.SETARA && window.SETARA.baseUrl) ? window.SETARA.baseUrl : '/setara';
    var card = document.getElementById('queueCard');
    var statusEl = document.getElementById('queueStatusText');
    var remainEl = document.getElementById('queueRemainText');
    var calledBanner = document.getElementById('queueCalledBanner');

    function poll() {
      var q = idAntrean ? ('?id=' + encodeURIComponent(idAntrean)) : '';
      fetch(base + '/api/antrean_poll.php' + q, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.ok || !res.data || !res.data.antrean) return;
          var a = res.data.antrean;
          if (statusEl) statusEl.textContent = a.status_label || a.status;
          if (remainEl && typeof a.sisa_antrean !== 'undefined') {
            remainEl.textContent = a.status === 'dipanggil'
              ? 'Giliran Anda sekarang!'
              : ('Sisa antrean di depan Anda: ' + a.sisa_antrean + ' orang');
          }

          var modes = (a.mode_notifikasi || 'getar,kedip,teks').split(',');
          if (a.status === 'dipanggil') {
            if (card && modes.indexOf('kedip') !== -1) {
              card.classList.add('called');
            }
            if (calledBanner) {
              calledBanner.hidden = false;
            }
            if (!vibrated && modes.indexOf('getar') !== -1 && navigator.vibrate) {
              navigator.vibrate([400, 200, 400, 200, 800]);
              vibrated = true;
            }
          } else {
            if (card) card.classList.remove('called');
            if (calledBanner) calledBanner.hidden = true;
            vibrated = false;
          }
        })
        .catch(function () {});
    }

    poll();
    setInterval(poll, 5000);
  });
})();
