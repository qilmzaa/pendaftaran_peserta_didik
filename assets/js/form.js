/* =============================================================
   form.js - JavaScript vanilla (tanpa jQuery / framework)
   Validasi klien, event handling, modal konfirmasi, cek NISN AJAX
   ============================================================= */
(function () {
  'use strict';

  // ---------- Elemen yang sering dipakai ----------
  var form = document.getElementById('formPendaftaran');
  if (!form) {
    initNavbar();
    return;
  }

  var inpNama     = document.getElementById('nama_lengkap');
  var inpNisn     = document.getElementById('nisn');
  var inpLahir    = document.getElementById('tempat_lahir');
  var inpTgl      = document.getElementById('tanggal_lahir');
  var inpAlamat   = document.getElementById('alamat');
  var inpSekolah  = document.getElementById('asal_sekolah');
  var inpHp       = document.getElementById('no_hp');
  var inpJurusan  = document.getElementById('jurusan');
  var inpSetuju   = document.getElementById('setuju');
  var groupJk     = document.getElementById('groupJenisKelamin');
  var errJk       = document.getElementById('errJenisKelamin');
  var alertBox    = document.getElementById('alertNotifikasi');
  var modalEl     = document.getElementById('modalKonfirmasi');
  var modal       = (window.bootstrap && modalEl) ? new bootstrap.Modal(modalEl) : null;

  // Status hasil pengecekan NISN via AJAX
  var nisnTersedia = true;   // false = NISN sudah terdaftar
  var cekTimer = null;

  var ATURAN_NAMA = /^[A-Za-zÀ-ÿ\s.'-]+$/;
  var ATURAN_NISN = /^\d{10}$/;
  var ATURAN_HP   = /^(?:\+62|0)\d{8,12}$/;

  // ============================================================
  // UTILITAS VALIDASI
  // ============================================================
  function setError(input, pesan) {
    if (!input) return;
    input.classList.add('is-invalid');
    input.classList.remove('is-valid');
    input.setAttribute('aria-invalid', 'true');
    var fb = form.querySelector('[data-error-for="' + input.id + '"]');
    if (fb && pesan) fb.textContent = pesan;
  }

  function clearError(input) {
    if (!input) return;
    input.classList.remove('is-invalid');
    input.removeAttribute('aria-invalid');
  }

  function setValid(input) {
    if (!input) return;
    input.classList.remove('is-invalid');
    input.classList.add('is-valid');
    input.removeAttribute('aria-invalid');
  }

  function setValue(el) {
    return (el && typeof el.value === 'string') ? el.value.trim() : '';
  }

  /** Validasi satu per satu. Mengembalikan true bila seluruh form valid. */
  function validasiSemua(tandaiValid) {
    var pertamaError = null;
    var daftarError = [];

    // 1. Nama lengkap
    var nama = setValue(inpNama);
    if (nama === '') {
      daftarError.push('nama_lengkap');
      if (tandaiValid) setError(inpNama, 'Nama lengkap wajib diisi.');
      pertamaError = pertamaError || inpNama;
    } else if (nama.length > 100) {
      daftarError.push('nama_lengkap');
      if (tandaiValid) setError(inpNama, 'Nama lengkap maksimal 100 karakter.');
      pertamaError = pertamaError || inpNama;
    } else if (!ATURAN_NAMA.test(nama)) {
      daftarError.push('nama_lengkap');
      if (tandaiValid) setError(inpNama, 'Nama hanya boleh berisi huruf, spasi, titik, dan tanda hubung.');
      pertamaError = pertamaError || inpNama;
    } else {
      if (tandaiValid) setValid(inpNama); else clearError(inpNama);
    }

    // 2. NISN (tepat 10 digit angka)
    var nisn = setValue(inpNisn);
    if (nisn === '') {
      daftarError.push('nisn');
      if (tandaiValid) setError(inpNisn, 'NISN wajib diisi.');
      pertamaError = pertamaError || inpNisn;
    } else if (!ATURAN_NISN.test(nisn)) {
      daftarError.push('nisn');
      if (tandaiValid) setError(inpNisn, 'NISN harus berupa tepat 10 digit angka.');
      pertamaError = pertamaError || inpNisn;
    } else if (!nisnTersedia) {
      // Hasil cek AJAX: NISN sudah terdaftar
      daftarError.push('nisn');
      if (tandaiValid) setError(inpNisn, 'NISN sudah terdaftar. Silakan gunakan NISN lain.');
      pertamaError = pertamaError || inpNisn;
    } else {
      if (tandaiValid) setValid(inpNisn); else clearError(inpNisn);
    }

    // 3. Tempat lahir
    var tempat = setValue(inpLahir);
    if (tempat === '') {
      daftarError.push('tempat_lahir');
      if (tandaiValid) setError(inpLahir, 'Tempat lahir wajib diisi.');
      pertamaError = pertamaError || inpLahir;
    } else if (tempat.length > 50) {
      daftarError.push('tempat_lahir');
      if (tandaiValid) setError(inpLahir, 'Tempat lahir maksimal 50 karakter.');
      pertamaError = pertamaError || inpLahir;
    } else {
      if (tandaiValid) setValid(inpLahir); else clearError(inpLahir);
    }

    // 4. Tanggal lahir (wajib, tidak boleh masa depan)
    var tgl = setValue(inpTgl);
    var hariIni = new Date().toISOString().slice(0, 10);
    if (tgl === '') {
      daftarError.push('tanggal_lahir');
      if (tandaiValid) setError(inpTgl, 'Tanggal lahir wajib diisi.');
      pertamaError = pertamaError || inpTgl;
    } else if (tgl > hariIni) {
      daftarError.push('tanggal_lahir');
      if (tandaiValid) setError(inpTgl, 'Tanggal lahir tidak boleh di masa depan.');
      pertamaError = pertamaError || inpTgl;
    } else {
      if (tandaiValid) setValid(inpTgl); else clearError(inpTgl);
    }

    // 5. Jenis kelamin (radio, wajib)
    var jk = form.querySelector('input[name="jenis_kelamin"]:checked');
    if (!jk) {
      daftarError.push('jenis_kelamin');
      if (tandaiValid) {
        if (groupJk) groupJk.classList.add('is-invalid-group');
        if (errJk) errJk.textContent = 'Silakan pilih jenis kelamin.';
      }
      pertamaError = pertamaError || groupJk;
    } else {
      if (tandaiValid) {
        if (groupJk) groupJk.classList.remove('is-invalid-group');
        if (errJk) errJk.textContent = '';
      }
    }

    // 6. Alamat
    var alamat = setValue(inpAlamat);
    if (alamat === '') {
      daftarError.push('alamat');
      if (tandaiValid) setError(inpAlamat, 'Alamat wajib diisi.');
      pertamaError = pertamaError || inpAlamat;
    } else {
      if (tandaiValid) setValid(inpAlamat); else clearError(inpAlamat);
    }

    // 7. Asal sekolah
    var sekolah = setValue(inpSekolah);
    if (sekolah === '') {
      daftarError.push('asal_sekolah');
      if (tandaiValid) setError(inpSekolah, 'Asal sekolah wajib diisi.');
      pertamaError = pertamaError || inpSekolah;
    } else if (sekolah.length > 100) {
      daftarError.push('asal_sekolah');
      if (tandaiValid) setError(inpSekolah, 'Asal sekolah maksimal 100 karakter.');
      pertamaError = pertamaError || inpSekolah;
    } else {
      if (tandaiValid) setValid(inpSekolah); else clearError(inpSekolah);
    }

    // 8. Nomor HP (angka, diawali +62 atau 0, panjang 10-15 digit)
    var hp = setValue(inpHp);
    if (hp === '') {
      daftarError.push('no_hp');
      if (tandaiValid) setError(inpHp, 'Nomor HP wajib diisi.');
      pertamaError = pertamaError || inpHp;
    } else if (!ATURAN_HP.test(hp) || hp.length < 10 || hp.length > 15) {
      daftarError.push('no_hp');
      if (tandaiValid) setError(inpHp, 'Nomor HP tidak valid. Gunakan angka saja, diawali +62 atau 0, panjang 10-15 digit.');
      pertamaError = pertamaError || inpHp;
    } else {
      if (tandaiValid) setValid(inpHp); else clearError(inpHp);
    }

    // 9. Jurusan (whitelist RPL / TKJ)
    var jurusan = inpJurusan ? inpJurusan.value : '';
    if (jurusan !== 'RPL' && jurusan !== 'TKJ') {
      daftarError.push('jurusan');
      if (tandaiValid) setError(inpJurusan, 'Silakan pilih jurusan RPL atau TKJ.');
      pertamaError = pertamaError || inpJurusan;
    } else {
      if (tandaiValid) setValid(inpJurusan); else clearError(inpJurusan);
    }

    // 10. Pernyataan persetujuan
    if (!inpSetuju || !inpSetuju.checked) {
      daftarError.push('setuju');
      if (tandaiValid && inpSetuju) {
        inpSetuju.classList.add('is-invalid');
        var fbSetuju = form.querySelector('[data-error-for="setuju"]');
        if (fbSetuju) fbSetuju.textContent = 'Anda harus menyetujui pernyataan ini.';
      }
      pertamaError = pertamaError || inpSetuju;
    } else if (inpSetuju) {
      inpSetuju.classList.remove('is-invalid');
    }

    return { valid: daftarError.length === 0, errors: daftarError, first: pertamaError };
  }

  // ============================================================
  // ALERT / NOTIFIKASI
  // ============================================================
  function tampilkanNotifikasi(tipe, pesan) {
    if (!alertBox) return;
    var ikon = {
      success: 'bi-check-circle-fill',
      danger:  'bi-exclamation-octagon-fill',
      warning: 'bi-exclamation-triangle-fill',
      info:    'bi-info-circle-fill'
    }[tipe] || 'bi-info-circle-fill';

    alertBox.className = 'alert alert-' + tipe + ' alert-dismissible fade show';
    alertBox.innerHTML =
      '<i class="bi ' + ikon + ' me-2"></i>' + pesan +
      '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>';
    alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function bersihkanNotifikasi() {
    if (!alertBox) return;
    alertBox.className = 'd-none';
    alertBox.innerHTML = '';
  }

  /** Susun pesan alert dari hasil validasi (sebutkan alasan bila terkait NISN). */
  function pesanAlert(hasil) {
    var jumlah = hasil.errors.length;
    var dasar = 'Formulir belum valid. Silakan periksa kembali <strong>' + jumlah +
                '</strong> isian yang ditandai merah.';
    if (hasil.errors.indexOf('nisn') !== -1) {
      if (!nisnTersedia) {
        return '<strong>NISN sudah terdaftar.</strong> Silakan gunakan NISN lain. ' + dasar;
      }
      return '<strong>NISN harus berupa tepat 10 digit angka.</strong> ' + dasar;
    }
    if (hasil.errors.indexOf('no_hp') !== -1) {
      return '<strong>Nomor HP tidak valid.</strong> Gunakan angka saja, diawali +62 atau 0, ' +
             'panjang 10-15 digit. ' + dasar;
    }
    return dasar;
  }

  // ============================================================
  // RINGKASAN MODAL
  // ============================================================
  function isiRingkasan() {
    var body = document.getElementById('ringkasanBody');
    if (!body) return;
    var jk = form.querySelector('input[name="jenis_kelamin"]:checked');
    var jurusanText = inpJurusan.options[inpJurusan.selectedIndex]
      ? inpJurusan.options[inpJurusan.selectedIndex].text : '';

    var data = [
      ['Nama Lengkap',  setValue(inpNama)],
      ['NISN',          setValue(inpNisn)],
      ['Tempat Lahir',  setValue(inpLahir)],
      ['Tanggal Lahir', tanggalIndo(setValue(inpTgl))],
      ['Jenis Kelamin', jk ? jk.value : '-'],
      ['Alamat',        setValue(inpAlamat)],
      ['Asal Sekolah',  setValue(inpSekolah)],
      ['Nomor HP',      setValue(inpHp)],
      ['Pilihan Jurusan', jurusanText]
    ];

    var html = '';
    data.forEach(function (baris) {
      html += '<tr><th>' + baris[0] + '</th><td>' + escHtml(baris[1] || '-') + '</td></tr>';
    });
    body.innerHTML = html;
  }

  function escHtml(t) {
    return String(t)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  function tanggalIndo(tgl) {
    if (!tgl) return '-';
    var bulan = ['Januari','Februari','Maret','April','Mei','Juni',
                 'Juli','Agustus','September','Oktober','November','Desember'];
    var p = tgl.split('-');
    if (p.length !== 3) return tgl;
    return parseInt(p[2], 10) + ' ' + bulan[parseInt(p[1], 10) - 1] + ' ' + p[0];
  }

  // ============================================================
  // CEK NISN DUPLIKAT (AJAX fetch)
  // ============================================================
  function cekNisnDuplikat(nisn, dariEvent) {
    if (!ATURAN_NISN.test(nisn)) {
      nisnTersedia = true;
      setStatusNisn('', '');
      return;
    }
    if (dariEvent) {
      setStatusNisn('loading', 'Memeriksa NISN...');
    }
    if (cekTimer) clearTimeout(cekTimer);
    cekTimer = setTimeout(function () {
      fetch('cek_nisn.php?nisn=' + encodeURIComponent(nisn), {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
      })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          if (!ATURAN_NISN.test(setValue(inpNisn))) return; // sudah diubah
          if (json.terdaftar) {
            nisnTersedia = false;
            setStatusNisn('bad', 'NISN sudah terdaftar!');
            setError(inpNisn, 'NISN sudah terdaftar. Silakan gunakan NISN lain.');
            tampilkanNotifikasi('danger', 'NISN <strong>' + escHtml(nisn) + '</strong> sudah terdaftar. Gunakan NISN lain.');
          } else {
            nisnTersedia = true;
            setStatusNisn('ok', 'NISN tersedia');
            if (inpNisn.classList.contains('is-invalid')) {
              clearError(inpNisn);
            }
          }
        })
        .catch(function () {
          nisnTersedia = true;
          setStatusNisn('', 'Cek NISN gagal, lanjutkan.');
        });
    }, 350); // debounce
  }

  function setStatusNisn(kelas, teks) {
    var el = document.getElementById('nisnStatus');
    if (!el) return;
    el.className = 'duplikat-note ' + kelas;
    el.textContent = teks;
  }

  // ============================================================
  // EVENT: oninput / "input" - Nama lengkap (penghitung karakter)
  // ============================================================
  inpNama.addEventListener('input', function () {
    var nilai = inpNama.value.trim();
    var count = document.getElementById('namaCount');
    var dot = document.getElementById('namaValid');
    if (count) {
      count.textContent = String(inpNama.value.length);
      var wrap = count.parentElement;
      wrap.classList.remove('ok', 'bad');
      if (nilai !== '' && ATURAN_NAMA.test(nilai) && nilai.length <= 100) {
        wrap.classList.add('ok');
      } else if (inpNama.value.length >= 100) {
        wrap.classList.add('bad');
      }
    }
    // Indikator valid hijau
    if (dot) {
      var valid = nilai !== '' && ATURAN_NAMA.test(nilai) && nilai.length <= 100;
      dot.classList.toggle('show', valid);
    }
    if (inpNama.classList.contains('is-invalid')) {
      if (nilai !== '' && ATURAN_NAMA.test(nilai) && nilai.length <= 100) clearError(inpNama);
    }
    bersihkanNotifikasi();
  });

  // ============================================================
  // EVENT: onkeyup / "keyup" - NISN (penghitung digit + cek duplikat)
  // ============================================================
  inpNisn.addEventListener('keyup', function () {
    // Bersihkan karakter non-angka agar selalu mengikuti aturan
    if (/[^\d]/.test(inpNisn.value)) {
      inpNisn.value = inpNisn.value.replace(/\D/g, '');
    }
    var jumlah = inpNisn.value.length;
    var elCount = document.getElementById('nisnCount');
    if (elCount) {
      elCount.textContent = jumlah + '/10 digit';
      elCount.classList.remove('ok', 'bad');
      if (jumlah === 10) elCount.classList.add('ok');
      else if (jumlah > 0) elCount.classList.add('bad');
    }

    // Reset status duplikat lalu cek ulang bila sudah 10 digit
    if (jumlah < 10) {
      nisnTersedia = true;
      setStatusNisn('', '');
      if (inpNisn.classList.contains('is-invalid')) clearError(inpNisn);
    } else if (jumlah === 10) {
      cekNisnDuplikat(inpNisn.value, true);
    }
    bersihkanNotifikasi();
  });

  // Pastikan hanya angka saat mengetik (event input sebagai pengaman tambahan)
  inpNisn.addEventListener('input', function () {
    if (/[^\d]/.test(inpNisn.value)) inpNisn.value = inpNisn.value.replace(/\D/g, '');
    if (inpNisn.value.length === 10 && nisnTersedia) {
      if (inpNisn.classList.contains('is-invalid')) clearError(inpNisn);
    }
  });

  // ============================================================
  // EVENT: onkeyup / "keyup" - Nomor HP (penghitung digit)
  // ============================================================
  inpHp.addEventListener('keyup', function () {
    var nilai = inpHp.value.trim();
    var jumlahDigit = nilai.replace(/\D/g, '').length;
    var elCount = document.getElementById('hpCount');
    if (elCount) {
      elCount.textContent = jumlahDigit + ' digit';
      elCount.classList.remove('ok', 'bad');
      var panjang = nilai.length;
      if (panjang >= 10 && panjang <= 15 && ATURAN_HP.test(nilai)) {
        elCount.classList.add('ok');
      } else if (nilai !== '') {
        elCount.classList.add('bad');
      }
    }
    if (inpHp.classList.contains('is-invalid')) {
      if (nilai !== '' && ATURAN_HP.test(nilai) && nilai.length >= 10 && nilai.length <= 15) {
        clearError(inpHp);
      }
    }
    bersihkanNotifikasi();
  });

  inpHp.addEventListener('input', function () {
    var nilai = inpHp.value.trim();
    var panjang = nilai.length;
    var elCount = document.getElementById('hpCount');
    if (elCount && nilai !== '') {
      elCount.classList.remove('ok', 'bad');
      if (panjang >= 10 && panjang <= 15 && ATURAN_HP.test(nilai)) elCount.classList.add('ok');
      else elCount.classList.add('bad');
    }
    if (inpHp.classList.contains('is-invalid') &&
        nilai !== '' && ATURAN_HP.test(nilai) && panjang >= 10 && panjang <= 15) {
      clearError(inpHp);
    }
  });

  // ============================================================
  // EVENT: onchange / "change" - Dropdown jurusan (info singkat)
  // ============================================================
  inpJurusan.addEventListener('change', function () {
    var info = document.getElementById('infoJurusan');
    var pilih = inpJurusan.value;
    var teks = {
      'RPL': '<strong>Rekayasa Perangkat Lunak:</strong> fokus pada pemrograman, ' +
             'pengembangan aplikasi/web, dan basis data. Cocok untuk yang suka logika & koding.',
      'TKJ': '<strong>Teknik Komputer &amp; Jaringan:</strong> fokus pada perakitan, ' +
             'instalasi jaringan, server, dan perawatan perangkat komputer.'
    };
    if (info) {
      if (teks[pilih]) {
        info.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i>' + teks[pilih];
        info.classList.remove('d-none');
      } else {
        info.classList.add('d-none');
        info.innerHTML = '';
      }
    }
    if (pilih === 'RPL' || pilih === 'TKJ') {
      clearError(inpJurusan);
    }
    bersihkanNotifikasi();
  });

  // Bersihkan error saat user mengisi ulang field lain
  [inpLahir, inpTgl, inpAlamat, inpSekolah].forEach(function (el) {
    el.addEventListener('input', function () {
      if (el.classList.contains('is-invalid') && setValue(el) !== '') clearError(el);
      bersihkanNotifikasi();
    });
  });

  // Radio jenis kelamin
  Array.prototype.forEach.call(
    form.querySelectorAll('input[name="jenis_kelamin"]'),
    function (radio) {
      radio.addEventListener('change', function () {
        if (groupJk) groupJk.classList.remove('is-invalid-group');
        if (errJk) errJk.textContent = '';
        bersihkanNotifikasi();
      });
    }
  );

  // Checkbox persetujuan
  inpSetuju.addEventListener('change', function () {
    if (inpSetuju.checked) inpSetuju.classList.remove('is-invalid');
    bersihkanNotifikasi();
  });

  // ============================================================
  // EVENT: onsubmit / "submit" - validasi sebelum konfirmasi
  // ============================================================
  form.addEventListener('submit', function (e) {
    var hasil = validasiSemua(true);
    if (!hasil.valid) {
      // Mencegah pengiriman bila form tidak valid
      e.preventDefault();
      e.stopPropagation();
      tampilkanNotifikasi('danger', pesanAlert(hasil));
      if (hasil.first && hasil.first.scrollIntoView) {
        hasil.first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof hasil.first.focus === 'function') {
          setTimeout(function () { hasil.first.focus({ preventScroll: true }); }, 350);
        }
      }
      return false;
    }
    return true;
  });

  // ============================================================
  // EVENT: onclick - Tombol DAFTAR (buka modal konfirmasi)
  // ============================================================
  var btnDaftar = document.getElementById('btnDaftar');
  btnDaftar.addEventListener('click', function () {
    bersihkanNotifikasi();
    var hasil = validasiSemua(true);

    if (!hasil.valid) {
      tampilkanNotifikasi('danger', pesanAlert(hasil));
      if (hasil.first && hasil.first.scrollIntoView) {
        hasil.first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof hasil.first.focus === 'function') {
          setTimeout(function () { hasil.first.focus({ preventScroll: true }); }, 350);
        }
      }
      return; // tidak membuka modal
    }

    if (!nisnTersedia) {
      tampilkanNotifikasi('danger', 'NISN sudah terdaftar. Silakan gunakan NISN lain.');
      return;
    }

    isiRingkasan();
    if (modal) modal.show();
  });

  // ============================================================
  // EVENT: onclick - Tombol PERBAIKI DATA (tutup modal, data tetap)
  // ============================================================
  var btnPerbaiki = document.getElementById('btnPerbaiki');
  btnPerbaiki.addEventListener('click', function () {
    if (modal) modal.hide();
    // Data pada formulir tetap seperti semula
    tampilkanNotifikasi('info', 'Data tetap tersimpan di formulir. Silakan perbaiki bila ada yang salah.');
    setTimeout(function () {
      if (inpNama) inpNama.focus();
    }, 350);
  });

  // ============================================================
  // EVENT: onclick - Tombol SETUJU & KIRIM (submit ke proses.php)
  // ============================================================
  var btnKirim = document.getElementById('btnKirim');
  btnKirim.addEventListener('click', function () {
    // Validasi ulang sebelum benar-benar dikirim
    var hasil = validasiSemua(true);
    if (!hasil.valid || !nisnTersedia) {
      if (modal) modal.hide();
      tampilkanNotifikasi('danger', 'Data berubah dan tidak valid. Silakan periksa kembali formulir.');
      return;
    }

    // Nonaktifkan tombol sambil memproses
    btnKirim.disabled = true;
    document.getElementById('kirimTeks').classList.add('d-none');
    document.getElementById('kirimLoading').classList.remove('d-none');
    var btnPerbaikiEl = document.getElementById('btnPerbaiki');
    if (btnPerbaikiEl) btnPerbaikiEl.disabled = true;

    // Kirim form (form.submit() = POST ke proses.php)
    form.submit();
  });

  // Reset tombol kirim bila modal dibuka lagi
  if (modalEl) {
    modalEl.addEventListener('hidden.bs.modal', function () {
      btnKirim.disabled = false;
      document.getElementById('kirimTeks').classList.remove('d-none');
      document.getElementById('kirimLoading').classList.add('d-none');
      var btnPerbaikiEl = document.getElementById('btnPerbaiki');
      if (btnPerbaikiEl) btnPerbaikiEl.disabled = false;
    });
  }

  // ---------- Init counter awal (saat data lama terisi ulang) ----------
  (function initAwal() {
    if (inpNama.value) inpNama.dispatchEvent(new Event('input'));
    if (inpNisn.value) inpNisn.dispatchEvent(new Event('keyup'));
    if (inpHp.value) inpHp.dispatchEvent(new Event('keyup'));
    if (inpJurusan.value) inpJurusan.dispatchEvent(new Event('change'));
    if (inpNisn.value.length === 10) cekNisnDuplikat(inpNisn.value, true);
  })();

  initNavbar();

  // ---------- Utilitas navbar (efek scroll) ----------
  function initNavbar() {
    var nav = document.querySelector('.navbar-scroll');
    if (!nav) return;
    var onScroll = function () {
      nav.classList.toggle('scrolled', window.scrollY > 12);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
})();
