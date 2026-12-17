/* Bantuan Suara (Web Speech API id-ID), aktif hanya setelah tombol ditekan */
(function () {
  var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;

  function routeCommand(text) {
    var t = (text || '').toLowerCase();
    var base = (window.SETARA && window.SETARA.baseUrl) ? window.SETARA.baseUrl : '/setara';
    if (t.indexOf('dokter') !== -1 || t.indexOf('konsultasi') !== -1) return base + '/pasien/cari.php';
    if (t.indexOf('jadwal') !== -1) return base + '/pasien/jadwal_saya.php';
    if (t.indexOf('faskes') !== -1 || t.indexOf('klinik') !== -1) return base + '/pasien/faskes.php';
    if (t.indexOf('profil') !== -1) return base + '/pasien/profil.php';
    if (t.indexOf('aksesibilitas') !== -1) return base + '/pasien/aksesibilitas.php';
    if (t.indexOf('beranda') !== -1 || t.indexOf('rumah') !== -1) return base + '/pasien/beranda.php';
    return null;
  }

  document.addEventListener('DOMContentLoaded', function () {
    var fab = document.getElementById('voiceFab');
    var micBtns = document.querySelectorAll('[data-voice-dictate]');

    if (!SpeechRec) {
      if (fab) fab.style.display = 'none';
      for (var i = 0; i < micBtns.length; i++) {
        micBtns[i].style.display = 'none';
      }
      var altMsgs = document.querySelectorAll('[data-voice-fallback]');
      for (var j = 0; j < altMsgs.length; j++) {
        altMsgs[j].hidden = false;
      }
      return;
    }

    var activeRec = null;

    function startListening(opts) {
      if (activeRec) {
        try { activeRec.abort(); } catch (e) {}
      }
      var rec = new SpeechRec();
      rec.lang = 'id-ID';
      rec.interimResults = false;
      rec.maxAlternatives = 1;
      activeRec = rec;

      if (opts.btn) opts.btn.classList.add('listening');
      window.setaraToast('Mendengarkan... silakan berbicara', '');

      rec.onresult = function (ev) {
        var text = ev.results[0][0].transcript;
        if (opts.targetInput) {
          var cur = opts.targetInput.value;
          opts.targetInput.value = cur ? (cur + ' ' + text) : text;
          opts.targetInput.focus();
          window.setaraToast('Dikte: "' + text + '"', 'ok');
        } else {
          var dest = routeCommand(text);
          if (dest) {
            window.setaraToast('Membuka: "' + text + '"', 'ok');
            setTimeout(function () { window.location.href = dest; }, 450);
          } else {
            window.setaraToast('Perintah "' + text + '" belum dikenali. Coba: buka dokter, jadwal, faskes, profil.', 'err');
          }
        }
      };

      rec.onerror = function (ev) {
        var err = ev && ev.error ? ev.error : '';
        if (err === 'aborted') return;
        var msg = 'Mikrofon tidak menangkap suara. Gunakan ketik manual.';
        if (err === 'not-allowed' || err === 'service-not-allowed') {
          msg = 'Izin mikrofon ditolak browser. Aktifkan izin mikrofon atau gunakan ketik manual.';
        } else if (err === 'audio-capture') {
          msg = 'Perangkat mikrofon tidak ditemukan. Gunakan menu atau ketik manual.';
        } else if (err === 'network') {
          msg = 'Layanan pengenalan suara butuh koneksi internet. Gunakan menu atau ketik manual.';
        } else if (err === 'no-speech') {
          msg = 'Suara belum terdengar. Coba ucapkan lebih dekat atau gunakan ketik manual.';
        }
        window.setaraToast(msg, 'err');
      };

      rec.onend = function () {
        if (opts.btn) opts.btn.classList.remove('listening');
        activeRec = null;
      };

      rec.start();
    }

    if (fab) {
      fab.addEventListener('click', function () {
        startListening({ btn: fab, targetInput: null });
      });
    }

    for (var k = 0; k < micBtns.length; k++) {
      micBtns[k].addEventListener('click', function () {
        var id = this.getAttribute('data-voice-dictate');
        var target = document.getElementById(id);
        if (target) {
          startListening({ btn: this, targetInput: target });
        }
      });
    }
  });
})();
