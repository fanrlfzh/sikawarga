(function () {
  var f = document.getElementById('iuranForm');
  if (!f) return;
  var $ = function (id) { return document.getElementById(id); };
  var data = JSON.parse($('rek-data').textContent || '[]');
  var idRek = $('id_rekening'), chips = $('rekChips'), seg = f.querySelectorAll('#seg button');
  var err = $('err'), up = $('up'), bukti = $('bukti');
  var awal = parseInt(f.getAttribute('data-rek'), 10) || 0;

  /* logo bank; jika berkas tidak ada/gagal dimuat, pakai lencana inisial berwarna */
  function inisial(el, r) {
    var t = r ? (r.jenis === 'DANA' ? 'DANA' : String(r.bank || 'BANK').replace(/^bank\s+/i, '')) : '?';
    el.textContent = t.toUpperCase();
    el.style.background = (r && r.warna) || '#5468F5';
    el.classList.add('ini');
  }
  function logo(r) {
    var el = document.createElement('span');
    el.className = 'lg';
    if (r && r.logo) {
      var im = document.createElement('img');
      im.src = r.logo; im.alt = '';
      im.onerror = function () { el.textContent = ''; inisial(el, r); };
      el.appendChild(im);
    } else { inisial(el, r); }
    return el;
  }

  function tampil(r) {
    idRek.value = r ? r.id : '';
    $('accNo').textContent = r ? r.no : '-';
    $('accAn').textContent = r ? 'a.n. ' + r.an : '';
    $('accLabel').textContent = 'Rekening tujuan Bendahara' + (r && r.jenis === 'BANK' && r.bank ? ' \u00b7 ' + r.bank : '');
    var box = $('accLogo'); box.innerHTML = '';
    if (r) box.appendChild(logo(r));
  }

  function setJenis(j, pilihId) {
    var list = data.filter(function (r) { return r.jenis === j; });
    var cur = list.filter(function (r) { return r.id === pilihId; })[0] || list[0] || null;
    seg.forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-j') === j); });

    chips.innerHTML = '';
    if (list.length > 1) {
      list.forEach(function (r) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'chip' + (cur && r.id === cur.id ? ' on' : '');
        b.appendChild(logo(r));
        var t = document.createElement('span'); t.textContent = r.bank || 'DANA'; b.appendChild(t);
        b.addEventListener('click', function () { setJenis(j, r.id); hide(); });
        chips.appendChild(b);
      });
      chips.hidden = false;
    } else { chips.hidden = true; }
    tampil(cur);
  }

  seg.forEach(function (b) {
    var j = b.getAttribute('data-j');
    var list = data.filter(function (r) { return r.jenis === j; });
    b.disabled = !list.length;
    var bl = b.querySelector('.bl');
    if (bl && j === 'DANA' && list.length) bl.appendChild(logo(list[0]));
    b.addEventListener('click', function () { setJenis(j, 0); hide(); });
  });

  var mulai = data.filter(function (r) { return r.id === awal; })[0];
  setJenis(mulai ? mulai.jenis : (data.some(function (r) { return r.jenis === 'DANA'; }) ? 'DANA' : 'BANK'), awal);

  /* nominal: format Rp 50.000 */
  $('nominal').addEventListener('input', function () {
    var v = this.value.replace(/\D/g, '');
    this.value = v ? 'Rp ' + v.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    hide();
  });

  /* bukti */
  var teksAwal = up.textContent;
  bukti.addEventListener('change', function () {
    up.textContent = bukti.files.length ? bukti.files[0].name : teksAwal;
    hide();
  });

  function show(t) { err.textContent = t; err.classList.add('on'); }
  function hide() { err.classList.remove('on'); }
  ['warga', 'bulan'].forEach(function (id) { $(id).addEventListener('change', hide); });

  f.addEventListener('submit', function (e) {
    var m = !$('warga').value ? 'Pilih nama warga.'
          : !$('bulan').value ? 'Pilih bulan iuran.'
          : !$('nominal').value.replace(/\D/g, '') ? 'Isi nominal iuran.'
          : parseInt($('nominal').value.replace(/\D/g, ''), 10) > 10000000 ? 'Nominal terlalu besar. Maksimal Rp 10.000.000 per pembayaran.'
          : !idRek.value ? 'Pilih metode pembayaran.'
          : !bukti.files.length ? 'Lengkapi bukti pembayaran sebelum mengirim.' : '';
    if (m) { e.preventDefault(); show(m); return; }
    $('send').disabled = true;
  });
})();