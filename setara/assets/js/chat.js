/* Chat konsultasi real-time sederhana (polling tiap 3 detik) */
(function () {
  document.addEventListener('DOMContentLoaded', function () {
    var list = document.getElementById('chatMessages');
    var form = document.getElementById('chatForm');
    if (!list) return;

    var idKons = list.getAttribute('data-konsultasi-id');
    var myUserId = parseInt(list.getAttribute('data-user-id'), 10);
    var lastId = parseInt(list.getAttribute('data-last-id') || '0', 10);
    var base = (window.SETARA && window.SETARA.baseUrl) ? window.SETARA.baseUrl : '/setara';
    var input = document.getElementById('chatInput');

    function scrollBottom() {
      window.scrollTo(0, document.body.scrollHeight);
    }

    function appendMsg(m) {
      var div = document.createElement('div');
      var isOut = parseInt(m.id_user, 10) === myUserId;
      div.className = 'bubble ' + (isOut ? 'out' : 'in');

      var textNode = document.createTextNode(m.isi_pesan);
      div.appendChild(textNode);

      var timeEl = document.createElement('span');
      timeEl.className = 'time';
      timeEl.textContent = m.waktu_short || '';
      div.appendChild(timeEl);

      list.appendChild(div);
      if (parseInt(m.id_pesan, 10) > lastId) {
        lastId = parseInt(m.id_pesan, 10);
      }
    }

    function poll() {
      fetch(base + '/api/chat_poll.php?id=' + encodeURIComponent(idKons) + '&after=' + lastId, {
        credentials: 'same-origin'
      }).then(function (r) { return r.json(); }).then(function (res) {
        if (!res.ok || !res.data) return;
        var msgs = res.data.messages || [];
        if (msgs.length > 0) {
          for (var i = 0; i < msgs.length; i++) {
            appendMsg(msgs[i]);
          }
          scrollBottom();
        }
        if (res.data.status === 'selesai' && form) {
          var notice = document.getElementById('chatClosedNotice');
          if (notice) notice.hidden = false;
          if (input) input.disabled = true;
        }
      }).catch(function () {});
    }

    if (form && input) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var msg = input.value.trim();
        if (!msg) return;
        if (msg.length > 2000) {
          window.setaraToast('Pesan maksimal 2000 karakter.', 'err');
          return;
        }
        var fd = new FormData();
        fd.append('csrf_token', window.SETARA.csrf);
        fd.append('id_konsultasi', idKons);
        fd.append('isi_pesan', msg);

        fetch(base + '/api/chat_send.php', {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
          if (res.ok && res.data && res.data.message) {
            appendMsg(res.data.message);
            input.value = '';
            scrollBottom();
          } else {
            window.setaraToast(res.error || 'Gagal mengirim pesan.', 'err');
          }
        }).catch(function () {
          window.setaraToast('Gangguan jaringan saat mengirim pesan.', 'err');
        });
      });
    }

    var quickBtns = document.querySelectorAll('[data-quick-reply]');
    for (var i = 0; i < quickBtns.length; i++) {
      quickBtns[i].addEventListener('click', function () {
        if (!input || input.disabled) return;
        input.value = this.getAttribute('data-quick-reply');
        input.focus();
      });
    }

    scrollBottom();
    setInterval(poll, 3000);
  });
})();
