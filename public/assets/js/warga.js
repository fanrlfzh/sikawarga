(function () {
  var f = document.getElementById('iuranForm');
  if (!f) return;
  var $ = function (id) { return document.getElementById(id); };
  var data = JSON.parse($('rek-data').textContent || '[]');
  var idRek = $('id_rekening'), pick = $('rekPilih'), seg = f.querySelectorAll('#seg button');
  var err = $('err'), up = $('up'), bukti = $('bukti');
  var awal = parseInt(f.getAttribute('data-rek'), 10) || 0;

  function tampil(r) {
    idRek.value = r ? r.id : '';
    $('accNo').textContent = r ? r.no : '-';
    $('accAn').textContent = r ? 'a.n. ' + r.an : '';
    $('accLabel').textContent = 'Rekening tujuan Bendahara' + (r && r.jenis === 'BANK' && r.bank ? ' \u00b7 ' + r.bank : '');
  }
  function setJenis(j, pilihId) {
    var list = data.filter(function (r) { return r.jenis === j; });
    seg.forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-j') === j); });
    pick.innerHTML = '';
    list.forEach(function (r) {
      var o = document.createElement('option');
      o.value = r.id; o.textContent = r.bank || 'DANA'; pick.appendChild(o);
    });
    pick.hidden = list.length < 2;
    var cur = list.filter(function (r) { return r.id === pilihId; })[0] || list[0] || null;
    if (cur) pick.value = cur.id;
    tampil(cur);
  }

  seg.forEach(function (b) {
    var j = b.getAttribute('data-j');
    b.disabled = !data.some(function (r) { return r.jenis === j; });
    b.addEventListener('click', function () { setJenis(j, 0); hide(); });
  });
  pick.addEventListener('change', function () {
    tampil(data.filter(function (r) { return String(r.id) === pick.value; })[0] || null);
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
  $('bulan').addEventListener('change', hide);

  /* cari & pilih nama warga */
  var wData = JSON.parse(($('warga-data') || {}).textContent || '[]');
  var cari = $('cariWarga'), idW = $('id_warga'), hasil = $('hasilWarga');
  var kosong = $('wargaKosong'), info = $('wargaInfo');
  var cocok = [], aktif = -1;

  function norm(t) { return String(t || '').toLowerCase().replace(/\s+/g, ' ').trim(); }
  function cariCocok() {
    var q = norm(cari.value);
    return q ? wData.filter(function (w) {
      return norm(w.nama).indexOf(q) > -1 || norm(w.alamat).indexOf(q) > -1;
    }) : [];
  }
  function tutup() {
    hasil.hidden = true; aktif = -1;
    cari.setAttribute('aria-expanded', 'false');
  }
  function pilihWarga(w) {
    idW.value = w.id; cari.value = w.nama;
    info.textContent = w.alamat; info.hidden = !w.alamat;
    kosong.classList.remove('on');
    tutup(); hide();
  }
  function tandai() {
    Array.prototype.forEach.call(hasil.children, function (li, i) {
      li.classList.toggle('on', i === aktif);
      if (i === aktif) li.scrollIntoView({ block: 'nearest' });
    });
  }
  function render() {
    cocok = cariCocok(); aktif = -1;
    hasil.innerHTML = '';
    if (!norm(cari.value)) { kosong.classList.remove('on'); tutup(); return; }
    kosong.classList.toggle('on', cocok.length === 0 && norm(cari.value) !== '');
    if (!cocok.length) { tutup(); return; }
    cocok.forEach(function (w) {
      var li = document.createElement('li');
      li.setAttribute('role', 'option');
      var b = document.createElement('b'); b.textContent = w.nama;
      var sm = document.createElement('small'); sm.textContent = w.alamat;
      li.appendChild(b); li.appendChild(sm);
      li.addEventListener('mousedown', function (e) { e.preventDefault(); pilihWarga(w); });
      hasil.appendChild(li);
    });
    hasil.hidden = false;
    cari.setAttribute('aria-expanded', 'true');
  }

  cari.addEventListener('input', function () {
    idW.value = ''; info.hidden = true; hide(); render();
  });
  cari.addEventListener('focus', function () { if (!idW.value && norm(cari.value)) render(); });
  cari.addEventListener('blur', function () {
    if (!idW.value) {
      var persis = wData.filter(function (w) { return norm(w.nama) === norm(cari.value); });
      if (persis.length === 1) { pilihWarga(persis[0]); return; }
    }
    tutup();
  });
  cari.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      if (hasil.hidden && norm(cari.value)) render();
      if (!cocok.length) return;
      e.preventDefault();
      aktif = e.key === 'ArrowDown' ? (aktif + 1) % cocok.length : (aktif - 1 + cocok.length) % cocok.length;
      tandai();
    } else if (e.key === 'Enter') {
      if (!hasil.hidden && cocok.length && (aktif > -1 || cocok.length === 1)) {
        e.preventDefault();
        pilihWarga(cocok[aktif > -1 ? aktif : 0]);
      } else if (!idW.value) {
        e.preventDefault();
      }
    } else if (e.key === 'Escape') {
      tutup();
    }
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest || !e.target.closest('.cari')) tutup();
  });

  /* nilai awal (setelah galat dari server) */
  if (idW.value) {
    var awalW = wData.filter(function (w) { return String(w.id) === idW.value; })[0];
    if (awalW) { cari.value = awalW.nama; info.textContent = awalW.alamat; info.hidden = !awalW.alamat; }
  }

  f.addEventListener('submit', function (e) {
    var ketik = cari.value.trim();
    var m = !idW.value ? (!ketik ? 'Pilih nama warga.'
                          : cariCocok().length === 0 ? 'Nama tidak ditemukan, hubungi Bendahara.'
                          : 'Pilih nama Anda dari hasil pencarian.')
          : !$('bulan').value ? 'Pilih bulan iuran.'
          : !$('nominal').value.replace(/\D/g, '') ? 'Isi nominal iuran.'
          : !idRek.value ? 'Pilih metode pembayaran.'
          : !bukti.files.length ? 'Lengkapi bukti pembayaran sebelum mengirim.' : '';
    if (m) { e.preventDefault(); show(m); if (!idW.value) cari.focus(); return; }
    $('send').disabled = true;
  });
})();