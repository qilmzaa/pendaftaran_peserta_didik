/* =============================================================
   admin.js - JavaScript panel administrator (vanilla, tanpa CDN)
   Semua event ditangani dengan event delegation / addEventListener.
   ============================================================= */
(function () {
  'use strict';

  // ---------------------------------------------------------
  // EVENT: click - buka/tutup sidebar (offcanvas di mobile)
  // ---------------------------------------------------------
  var btnSidebar = document.getElementById('btnSidebar');
  var sidebar = document.getElementById('adminSidebar');
  var overlay = document.getElementById('sidebarOverlay');

  function tutupSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('sidebar-terbuka');
    if (overlay) overlay.hidden = true;
    if (btnSidebar) btnSidebar.setAttribute('aria-expanded', 'false');
  }

  if (btnSidebar && sidebar) {
    btnSidebar.addEventListener('click', function () {
      var terbuka = sidebar.classList.toggle('sidebar-terbuka');
      if (overlay) overlay.hidden = !terbuka;
      btnSidebar.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    });
  }
  if (overlay) {
    overlay.addEventListener('click', tutupSidebar);
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutupSidebar();
  });

  // ---------------------------------------------------------
  // EVENT: click - tampilkan/sembunyikan password (halaman login)
  // ---------------------------------------------------------
  var btnMata = document.getElementById('btnTogglePassword');
  if (btnMata) {
    btnMata.addEventListener('click', function () {
      var input = document.getElementById('password');
      var ikon = document.getElementById('ikonMata');
      if (!input) return;
      var lihat = input.type === 'password';
      input.type = lihat ? 'text' : 'password';
      btnMata.setAttribute('aria-pressed', lihat ? 'true' : 'false');
      btnMata.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Tampilkan password');
      if (ikon) {
        ikon.className = lihat ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
    });
  }

  // ---------------------------------------------------------
  // Fungsi bantu validasi form sisi klien
  // ---------------------------------------------------------
  function setAneh(input, ada) {
    if (!input) return;
    input.classList.toggle('is-invalid', !!ada);
    input.classList.toggle('is-valid', !ada && input.value.trim() !== '');
    if (ada) {
      input.setAttribute('aria-invalid', 'true');
    } else {
      input.removeAttribute('aria-invalid');
    }
  }

  function hapusErrorSaatMengetik(form) {
    if (!form) return;
    var controls = form.querySelectorAll('.form-control');
    Array.prototype.forEach.call(controls, function (input) {
      // EVENT: input - bersihkan pesan error begitu pengguna mengetik
      input.addEventListener('input', function () {
        if (input.classList.contains('is-invalid')) {
          input.classList.remove('is-invalid');
          input.removeAttribute('aria-invalid');
        }
      });
    });
  }
  hapusErrorSaatMengetik(document.getElementById('formLogin'));
  hapusErrorSaatMengetik(document.getElementById('formKuota'));

  // ---------------------------------------------------------
  // EVENT: submit - validasi sisi klien halaman login
  // ---------------------------------------------------------
  var formLogin = document.getElementById('formLogin');
  if (formLogin) {
    formLogin.addEventListener('submit', function (e) {
      var username = document.getElementById('username');
      var password = document.getElementById('password');
      var kosong = false;

      if (!username || username.value.trim() === '') {
        setAneh(username, true);
        kosong = true;
      } else {
        setAneh(username, false);
      }
      if (!password || password.value === '') {
        setAneh(password, true);
        kosong = true;
      } else {
        setAneh(password, false);
      }

      if (kosong) {
        e.preventDefault();
        var fokus = formLogin.querySelector('.is-invalid');
        if (fokus) fokus.focus();
      }
    });
  }

  // ---------------------------------------------------------
  // EVENT: submit - validasi sisi klien form kuota (angka bulat > 0)
  // ---------------------------------------------------------
  var formKuota = document.getElementById('formKuota');
  if (formKuota) {
    formKuota.addEventListener('submit', function (e) {
      var input = document.getElementById('kuotaBaru');
      if (!input) return;
      var nilai = (input.value || '').trim();
      var valid = /^\d+$/.test(nilai) && parseInt(nilai, 10) >= 1 && parseInt(nilai, 10) <= 100000;
      setAneh(input, !valid);
      if (!valid) {
        e.preventDefault();
        input.focus();
      }
    });
  }

  // ---------------------------------------------------------
  // EVENT: click - konfirmasi buka/tutup pendaftaran (modal)
  // ---------------------------------------------------------
  var btnToggle = document.getElementById('btnToggleStatus');
  if (btnToggle && window.bootstrap) {
    btnToggle.addEventListener('click', function () {
      var statusBaru = btnToggle.getAttribute('data-status-baru') || 'tutup';
      var judul = document.getElementById('toggleJudul');
      var pesan = document.getElementById('togglePesan');
      var input = document.getElementById('inputStatusBaru');
      var modalEl = document.getElementById('modalToggle');
      if (!modalEl) return;

      if (judul) {
        judul.textContent = (statusBaru === 'tutup')
          ? 'Konfirmasi Tutup Pendaftaran'
          : 'Konfirmasi Buka Pendaftaran';
      }
      if (pesan) {
        pesan.textContent = (statusBaru === 'tutup')
          ? 'Formulir pendaftaran akan disembunyikan dan setiap pengiriman data ke proses.php akan ditolak di server. Lanjutkan?'
          : 'Formulir pendaftaran akan dibuka kembali dan data baru dapat tersimpan. Lanjutkan?';
      }
      if (input) input.value = statusBaru;

      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
  }

  // ---------------------------------------------------------
  // EVENT: click - tombol Detail (modal berisi seluruh data siswa)
  // ---------------------------------------------------------
  document.addEventListener('click', function (e) {
    var tombol = e.target;
    if (!tombol || !tombol.closest) return;

    var btnDetail = tombol.closest('.btn-detail');
    if (btnDetail) {
      var mentah = btnDetail.getAttribute('data-detail') || '{}';
      var data = {};
      try {
        data = JSON.parse(mentah);
      } catch (err) {
        data = {};
      }
      var isi = function (id, nilai) {
        var el = document.getElementById(id);
        if (el) el.textContent = nilai || '-';
      };
      isi('dNama', data.nama);
      isi('dNisn', data.nisn);
      isi('dJk', data.jk);
      isi('dLahir', data.tempat ? (data.tempat + ', ' + (data.lahir || '-')) : data.lahir);
      isi('dHp', data.hp);
      isi('dSekolah', data.sekolah);
      isi('dJurusan', data.jurusan);
      isi('dDaftar', data.daftar);
      isi('dAlamat', data.alamat);

      var modalDetail = document.getElementById('modalDetail');
      if (modalDetail && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalDetail).show();
      }
      return;
    }

    // ---------------------------------------------------------
    // EVENT: click - tombol Hapus (isi modal konfirmasi dulu)
    // ---------------------------------------------------------
    var btnHapus = tombol.closest('.btn-hapus');
    if (btnHapus) {
      var nama = btnHapus.getAttribute('data-nama') || '-';
      var id = btnHapus.getAttribute('data-id') || '';
      var elNama = document.getElementById('hapusNama');
      var elId = document.getElementById('hapusId');
      if (elNama) elNama.textContent = nama;
      if (elId) elId.value = id;

      var modalHapus = document.getElementById('modalHapus');
      if (modalHapus && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalHapus).show();
      }
    }
  });

  // ---------------------------------------------------------
  // Grafik donut jurusan (Chart.js lokal, dengan fallback)
  // ---------------------------------------------------------
  function gambarDonut() {
    var canvas = document.getElementById('donutJurusan');
    var wrap = document.getElementById('donutWrap');
    if (!canvas || !wrap) return;

    var d = window.DASHBOARD_DATA || { rpl: 0, tkj: 0, total: 0 };

    // Fallback: tanpa Chart.js atau data kosong -> pesan sederhana.
    if (!window.Chart || !d.total) {
      canvas.style.display = 'none';
      var p = document.createElement('p');
      p.className = 'text-muted small mb-0 mt-2';
      p.textContent = d.total ? 'Grafik tidak tersedia.' : 'Belum ada data untuk ditampilkan.';
      wrap.appendChild(p);
      return;
    }

    new Chart(canvas.getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: ['RPL', 'TKJ'],
        datasets: [{
          data: [d.rpl, d.tkj],
          backgroundColor: ['#4f46e5', '#14b8a6'],
          hoverBackgroundColor: ['#4338ca', '#0f766e'],
          borderWidth: 0,
          hoverOffset: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        cutout: '66%',
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) {
                var total = d.total || 1;
                var persen = Math.round((ctx.parsed / total) * 1000) / 10;
                return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + persen + '%)';
              }
            }
          }
        }
      }
    });
  }
  gambarDonut();

  // ---------------------------------------------------------
  // Alert flash otomatis tertutup (opsional, tetap bisa ditutup manual)
  // ---------------------------------------------------------
  var flash = document.getElementById('flashAdmin');
  if (flash) {
    setTimeout(function () {
      if (window.bootstrap && flash.classList.contains('show')) {
        bootstrap.Alert.getOrCreateInstance(flash).close();
      }
    }, 6000);
  }
})();
