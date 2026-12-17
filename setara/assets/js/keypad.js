/* Keypad numerik untuk OTP (.code-boxes) dan PIN (.pin-dots) */
(function () {
  function initOtpBoxes(root) {
    var boxes = root.querySelectorAll('.code-boxes input');
    var hidden = document.getElementById(root.getAttribute('data-target'));
    if (!boxes.length || !hidden) return;

    function syncHidden() {
      var val = '';
      for (var i = 0; i < boxes.length; i++) {
        val += (boxes[i].value || '').replace(/\D/g, '').slice(0, 1);
      }
      hidden.value = val;
    }

    for (var i = 0; i < boxes.length; i++) {
      (function (idx) {
        boxes[idx].addEventListener('input', function () {
          var v = this.value.replace(/\D/g, '');
          this.value = v.slice(0, 1);
          if (v.length > 1) {
            for (var k = 0; k < v.length && (idx + k) < boxes.length; k++) {
              boxes[idx + k].value = v[k];
            }
          }
          syncHidden();
          if (this.value && idx + 1 < boxes.length) {
            boxes[idx + 1].focus();
          }
        });
        boxes[idx].addEventListener('keydown', function (e) {
          if (e.key === 'Backspace' && !this.value && idx > 0) {
            boxes[idx - 1].value = '';
            boxes[idx - 1].focus();
            syncHidden();
          }
        });
      })(i);
    }

    var keys = root.querySelectorAll('.keypad button[data-key]');
    for (var j = 0; j < keys.length; j++) {
      keys[j].addEventListener('click', function () {
        var k = this.getAttribute('data-key');
        if (k === 'del') {
          for (var p = boxes.length - 1; p >= 0; p--) {
            if (boxes[p].value) {
              boxes[p].value = '';
              boxes[p].focus();
              break;
            }
          }
        } else if (k === 'ok') {
          syncHidden();
          var form = root.closest('form');
          if (form) form.submit();
        } else {
          for (var q = 0; q < boxes.length; q++) {
            if (!boxes[q].value) {
              boxes[q].value = k;
              if (q + 1 < boxes.length) boxes[q + 1].focus();
              break;
            }
          }
        }
        syncHidden();
      });
    }
    syncHidden();
  }

  function initPinDots(root) {
    var dots = root.querySelectorAll('.pin-dots i');
    var hidden = document.getElementById(root.getAttribute('data-target'));
    var maxLen = dots.length || 6;
    if (!hidden) return;

    function render() {
      var val = (hidden.value || '').replace(/\D/g, '').slice(0, maxLen);
      hidden.value = val;
      for (var i = 0; i < dots.length; i++) {
        dots[i].classList.toggle('on', i < val.length);
      }
    }

    var keys = root.querySelectorAll('.keypad button[data-key]');
    for (var j = 0; j < keys.length; j++) {
      keys[j].addEventListener('click', function () {
        var k = this.getAttribute('data-key');
        var val = (hidden.value || '').replace(/\D/g, '');
        if (k === 'del') {
          hidden.value = val.slice(0, -1);
        } else if (k === 'ok') {
          if (val.length === maxLen) {
            var form = root.closest('form');
            if (form) form.submit();
          }
        } else if (val.length < maxLen) {
          hidden.value = val + k;
        }
        render();
      });
    }

    // Dukung input keyboard langsung saat fokus di keypad area
    root.addEventListener('keydown', function (e) {
      if (/^[0-9]$/.test(e.key)) {
        e.preventDefault();
        if (hidden.value.length < maxLen) {
          hidden.value += e.key;
          render();
        }
      } else if (e.key === 'Backspace') {
        e.preventDefault();
        hidden.value = hidden.value.slice(0, -1);
        render();
      } else if (e.key === 'Enter' && hidden.value.length === maxLen) {
        var form = root.closest('form');
        if (form) form.submit();
      }
    });

    render();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var otpRoots = document.querySelectorAll('[data-keypad="otp"]');
    for (var i = 0; i < otpRoots.length; i++) initOtpBoxes(otpRoots[i]);
    var pinRoots = document.querySelectorAll('[data-keypad="pin"]');
    for (var j = 0; j < pinRoots.length; j++) initPinDots(pinRoots[j]);
  });
})();
