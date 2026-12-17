/* Pengaturan aksesibilitas SETARA: ukuran teks 3 level, kontras tinggi, bantuan suara */
(function () {
  var LS_KEY = 'setara_a11y';
  var root = document.documentElement;

  function loadLocal() {
    try {
      var raw = localStorage.getItem(LS_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function saveLocal(cfg) {
    try {
      localStorage.setItem(LS_KEY, JSON.stringify(cfg));
    } catch (e) {}
  }

  function currentFromDom() {
    return {
      ukuran_teks: root.getAttribute('data-text') || 'normal',
      mode_kontras: root.getAttribute('data-contrast') === 'tinggi' ? 1 : 0,
      bantuan_suara: (window.SETARA && window.SETARA.voiceEnabled) ? 1 : 0
    };
  }

  function syncControls(cfg) {
    var btns = document.querySelectorAll('[data-a11y-text]');
    for (var i = 0; i < btns.length; i++) {
      var val = btns[i].getAttribute('data-a11y-text');
      var isOn = (val === (cfg.ukuran_teks || 'normal'));
      btns[i].classList.toggle('on', isOn);
      btns[i].setAttribute('aria-pressed', isOn ? 'true' : 'false');
    }
    var hiddenUkuran = document.getElementById('pageUkuranInput');
    if (hiddenUkuran) hiddenUkuran.value = cfg.ukuran_teks || 'normal';

    var ctList = document.querySelectorAll('#a11yContrastToggle, [data-a11y-contrast]');
    for (var j = 0; j < ctList.length; j++) {
      ctList[j].checked = !!cfg.mode_kontras;
    }

    var vtList = document.querySelectorAll('#a11yVoiceToggle, [data-a11y-voice]');
    for (var k = 0; k < vtList.length; k++) {
      vtList[k].checked = !!cfg.bantuan_suara;
    }
  }

  function applyA11y(cfg) {
    var ukuran = cfg.ukuran_teks || 'normal';
    if (['normal', 'besar', 'sangat-besar'].indexOf(ukuran) === -1) {
      ukuran = 'normal';
    }
    root.setAttribute('data-text', ukuran);
    if (cfg.mode_kontras) {
      root.setAttribute('data-contrast', 'tinggi');
    } else {
      root.removeAttribute('data-contrast');
    }
    if (window.SETARA) {
      window.SETARA.voiceEnabled = !!cfg.bantuan_suara;
    }
    syncControls(cfg);
  }

  function persist(cfg) {
    saveLocal(cfg);
    if (!window.SETARA || !window.SETARA.baseUrl) return;
    var fd = new FormData();
    fd.append('ajax_a11y', '1');
    fd.append('csrf_token', window.SETARA.csrf || '');
    fd.append('ukuran_teks', cfg.ukuran_teks || 'normal');
    fd.append('mode_kontras', cfg.mode_kontras ? '1' : '0');
    fd.append('bantuan_suara', cfg.bantuan_suara ? '1' : '0');
    fetch(window.SETARA.baseUrl + '/pasien/aksesibilitas.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    }).catch(function () {});
  }

  var localCfg = loadLocal();
  if (localCfg && (!window.SETARA || !window.SETARA.loggedIn)) {
    applyA11y(localCfg);
  } else {
    syncControls(currentFromDom());
  }

  document.addEventListener('DOMContentLoaded', function () {
    var cur = (localCfg && (!window.SETARA || !window.SETARA.loggedIn)) ? localCfg : currentFromDom();
    applyA11y(cur);

    var modal = document.getElementById('a11yModal');
    var btnOpen = document.getElementById('btnA11yPanel');
    var btnClose = document.getElementById('btnCloseA11y');

    if (btnOpen && modal) {
      btnOpen.addEventListener('click', function () {
        modal.hidden = false;
        var firstBtn = modal.querySelector('[data-a11y-text]');
        if (firstBtn) firstBtn.focus();
      });
    }
    if (btnClose && modal) {
      btnClose.addEventListener('click', function () {
        modal.hidden = true;
        if (btnOpen) btnOpen.focus();
      });
    }
    if (modal) {
      modal.addEventListener('click', function (e) {
        if (e.target === modal) {
          modal.hidden = true;
          if (btnOpen) btnOpen.focus();
        }
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) {
          modal.hidden = true;
          if (btnOpen) btnOpen.focus();
        }
      });
    }

    var textBtns = document.querySelectorAll('[data-a11y-text]');
    for (var i = 0; i < textBtns.length; i++) {
      textBtns[i].addEventListener('click', function () {
        var cfg = currentFromDom();
        cfg.ukuran_teks = this.getAttribute('data-a11y-text');
        applyA11y(cfg);
        persist(cfg);
      });
    }

    var ctList = document.querySelectorAll('#a11yContrastToggle, [data-a11y-contrast]');
    for (var j = 0; j < ctList.length; j++) {
      ctList[j].addEventListener('change', function () {
        var cfg = currentFromDom();
        cfg.mode_kontras = this.checked ? 1 : 0;
        applyA11y(cfg);
        persist(cfg);
      });
    }

    var vtList = document.querySelectorAll('#a11yVoiceToggle, [data-a11y-voice]');
    for (var k = 0; k < vtList.length; k++) {
      vtList[k].addEventListener('change', function () {
        var cfg = currentFromDom();
        cfg.bantuan_suara = this.checked ? 1 : 0;
        applyA11y(cfg);
        persist(cfg);
      });
    }

    var msgEl = document.getElementById('a11yVoiceSupportMsg');
    if (msgEl) {
      var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!SpeechRec) {
        msgEl.textContent = 'Peramban ini tidak mendukung mikrofon suara. Gunakan navigasi ketik atau papan ketik.';
      } else {
        msgEl.textContent = 'Bantuan suara siap digunakan saat tombol mikrofon ditekan.';
      }
    }
  });
})();
