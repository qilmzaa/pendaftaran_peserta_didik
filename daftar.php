<?php
/**
 * daftar.php - Formulir pendaftaran calon siswa.
 * Data lama ($dataLama) dan pesan error ($errorGlobal) berasal dari sesi
 * yang diisi oleh proses.php saat validasi server gagal (Post/Redirect/Get).
 */
session_start();

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pengaturan.php';

// Status pendaftaran (logika bersama includes/pengaturan.php)
$infoPendaftaran = info_pendaftaran($koneksi);

$judul_halaman = 'Formulir Pendaftaran - PPDB SMK PGRI 2 Ponorogo';
$halaman_aktif = 'daftar';

// ---- Ambil data lama + pesan error dari sesi (hasil proses.php) ----
$dataLama = [];
if (!empty($_SESSION['data_lama']) && is_array($_SESSION['data_lama'])) {
    $dataLama = $_SESSION['data_lama'];
}
$errorGlobal = '';
if (!empty($_SESSION['error_global'])) {
    $errorGlobal = $_SESSION['error_global'];
}
$fieldErrors = [];
if (!empty($_SESSION['field_errors']) && is_array($_SESSION['field_errors'])) {
    $fieldErrors = $_SESSION['field_errors'];
}
// Bersihkan sesi agar tidak muncul lagi saat refresh halaman.
unset($_SESSION['data_lama'], $_SESSION['error_global'], $_SESSION['field_errors']);

/** Ambil nilai lama dengan fallback aman. */
function old_val($key, $default = '')
{
    global $dataLama;
    return isset($dataLama[$key]) ? $dataLama[$key] : $default;
}

/** Apakah field punya error dari server? */
function server_error($key)
{
    global $fieldErrors;
    return isset($fieldErrors[$key]) ? $fieldErrors[$key] : '';
}

$errNama   = server_error('nama_lengkap');
$errNisn   = server_error('nisn');
$errLahir  = server_error('tempat_lahir');
$errTgl    = server_error('tanggal_lahir');
$errJk     = server_error('jenis_kelamin');
$errAlamat = server_error('alamat');
$errSekolah= server_error('asal_sekolah');
$errHp     = server_error('no_hp');
$errJurusan= server_error('jurusan');

/** Tambahkan kelas is-invalid bila server menandai error. */
function cls($key, $kelas = 'form-control')
{
    $e = server_error($key);
    return trim($kelas . ($e !== '' ? ' is-invalid' : ''));
}
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="section section-form">
  <div class="container container-form">

    <div class="form-head text-center">
      <span class="section-kicker">Formulir Pendaftaran</span>
      <h1 class="form-title">Pendaftaran Peserta Didik Baru</h1>
      <p class="form-subtitle">
        SMK PGRI 2 Ponorogo &bull; Tahun Ajaran 2026/2027<br>
        Isi data dengan benar. Kolom bertanda <span class="required-star">*</span> wajib diisi.
      </p>
    </div>

    <!-- Alert error dari server (validation / duplikat / gagal simpan) -->
    <?php if ($errorGlobal !== ''): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert" id="alertServer">
        <i class="bi bi-exclamation-octagon-fill me-2"></i>
        <?= htmlspecialchars($errorGlobal, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <!-- Alert notifikasi umum (diisi oleh form.js) -->
    <div id="alertNotifikasi" class="d-none" aria-live="polite"></div>

    <?php if (!$infoPendaftaran['bisa']): ?>
    <!-- ===== PENDAFTARAN DITUTUP: kartu informasi, formulir TIDAK dirender ===== -->
    <div class="card app-card form-card" id="kartuPendaftaranTutup">
      <div class="card-body p-4 p-lg-5 text-center">
        <div class="tutup-ikon"><i class="bi bi-lock-fill"></i></div>
        <span class="section-kicker">Status Pendaftaran</span>
        <h2 class="form-title tutup-judul">Pendaftaran Ditutup</h2>
        <p class="form-subtitle">
          <?= htmlspecialchars($infoPendaftaran['pesan'], ENT_QUOTES, 'UTF-8') ?>.
          Formulir pendaftaran sementara tidak dapat diisi.
        </p>

        <div class="row justify-content-center g-3 mt-2 mb-4">
          <div class="col-sm-4 col-6">
            <div class="tutup-info">
              <strong><?= (int) $infoPendaftaran['terpakai'] ?></strong>
              <span>Terdaftar</span>
            </div>
          </div>
          <div class="col-sm-4 col-6">
            <div class="tutup-info">
              <strong><?= (int) $infoPendaftaran['kuota'] ?></strong>
              <span>Kuota</span>
            </div>
          </div>
          <div class="col-sm-4 col-6">
            <div class="tutup-info">
              <strong><?= (int) $infoPendaftaran['sisa'] ?></strong>
              <span>Sisa Kuota</span>
            </div>
          </div>
        </div>

        <div class="alert alert-warning alert-note mx-auto" style="max-width:620px" role="alert">
          <i class="bi bi-info-circle-fill me-2"></i>
          <?php if ($infoPendaftaran['alasan'] === 'penuh'): ?>
            Kuota pendaftaran sudah terpenuhi. Silakan hubungi panitia PPDB untuk informasi lebih lanjut.
          <?php else: ?>
            Pendaftaran akan dibuka kembali oleh panitia. Pantau pembaruan pada halaman beranda.
          <?php endif; ?>
        </div>

        <a href="index.php" class="btn btn-hero-primary btn-lg">
          <i class="bi bi-house-door-fill me-2"></i>Kembali ke Beranda
        </a>
      </div>
    </div>
    <?php else: ?>

    <div class="card app-card form-card">
      <div class="card-body p-4 p-lg-5">

        <!-- EVENT: submit - validasi klien sebelum konfirmasi -->
        <form id="formPendaftaran" action="proses.php" method="post" novalidate>

          <!-- ===== Nama Lengkap ===== -->
          <div class="row">
            <div class="col-lg-6 mb-3">
              <label for="nama_lengkap" class="form-label">
                Nama Lengkap <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                <input type="text" name="nama_lengkap" id="nama_lengkap"
                       class="<?= cls('nama_lengkap') ?>"
                       placeholder="Contoh: Budi Santoso"
                       maxlength="100" autocomplete="name"
                       value="<?= htmlspecialchars(old_val('nama_lengkap'), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $errNama !== '' ? 'aria-invalid="true"' : '' ?>>
                <div class="invalid-feedback" data-error-for="nama_lengkap">
                  <?= $errNama !== '' ? htmlspecialchars($errNama, ENT_QUOTES, 'UTF-8') : 'Nama lengkap wajib diisi.' ?>
                </div>
              </div>
              <!-- EVENT: input - penghitung karakter + indikator valid -->
              <div class="field-meta" id="metaNama">
                <span class="char-count"><span id="namaCount">0</span>/100 karakter</span>
                <span class="valid-dot" id="namaValid"><i class="bi bi-check-circle-fill"></i> Nama valid</span>
              </div>
            </div>

            <!-- ===== NISN ===== -->
            <div class="col-lg-6 mb-3">
              <label for="nisn" class="form-label">
                NISN <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-hash"></i></span>
                <input type="text" name="nisn" id="nisn"
                       class="<?= cls('nisn') ?>"
                       placeholder="10 digit angka"
                       inputmode="numeric" maxlength="10" autocomplete="off"
                       value="<?= htmlspecialchars(old_val('nisn'), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $errNisn !== '' ? 'aria-invalid="true"' : '' ?>>
                <div class="invalid-feedback" data-error-for="nisn">
                  <?= $errNisn !== '' ? htmlspecialchars($errNisn, ENT_QUOTES, 'UTF-8') : 'NISN harus tepat 10 digit angka.' ?>
                </div>
              </div>
              <!-- EVENT: keyup - penghitung digit + cek duplikat NISN (AJAX) -->
              <div class="field-meta" id="metaNisn">
                <span class="digit-count" id="nisnCount">0/10 digit</span>
                <span class="duplikat-note" id="nisnStatus"></span>
              </div>
            </div>
          </div>

          <div class="row">
            <!-- ===== Tempat Lahir ===== -->
            <div class="col-lg-6 mb-3">
              <label for="tempat_lahir" class="form-label">
                Tempat Lahir <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-geo-alt-fill"></i></span>
                <input type="text" name="tempat_lahir" id="tempat_lahir"
                       class="<?= cls('tempat_lahir') ?>"
                       placeholder="Contoh: Ponorogo"
                       maxlength="50" autocomplete="address-level2"
                       value="<?= htmlspecialchars(old_val('tempat_lahir'), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $errLahir !== '' ? 'aria-invalid="true"' : '' ?>>
                <div class="invalid-feedback" data-error-for="tempat_lahir">
                  <?= $errLahir !== '' ? htmlspecialchars($errLahir, ENT_QUOTES, 'UTF-8') : 'Tempat lahir wajib diisi.' ?>
                </div>
              </div>
            </div>

            <!-- ===== Tanggal Lahir ===== -->
            <div class="col-lg-6 mb-3">
              <label for="tanggal_lahir" class="form-label">
                Tanggal Lahir <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-calendar3"></i></span>
                <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                       class="<?= cls('tanggal_lahir') ?>"
                       max="<?= date('Y-m-d') ?>"
                       value="<?= htmlspecialchars(old_val('tanggal_lahir'), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $errTgl !== '' ? 'aria-invalid="true"' : '' ?>>
                <div class="invalid-feedback" data-error-for="tanggal_lahir">
                  <?= $errTgl !== '' ? htmlspecialchars($errTgl, ENT_QUOTES, 'UTF-8') : 'Tanggal lahir wajib diisi dan tidak boleh di masa depan.' ?>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <!-- ===== Jenis Kelamin ===== -->
            <div class="col-lg-6 mb-3">
              <label class="form-label">Jenis Kelamin <span class="required-star">*</span></label>
              <div class="radio-group <?= $errJk !== '' ? 'is-invalid-group' : '' ?>" id="groupJenisKelamin">
                <div class="radio-card">
                  <input class="form-check-input" type="radio" name="jenis_kelamin" id="jkLaki"
                         value="Laki-laki"
                         <?= old_val('jenis_kelamin') === 'Laki-laki' ? 'checked' : '' ?>>
                  <label class="form-check-label" for="jkLaki">
                    <i class="bi bi-gender-male"></i> Laki-laki
                  </label>
                </div>
                <div class="radio-card">
                  <input class="form-check-input" type="radio" name="jenis_kelamin" id="jkPerempuan"
                         value="Perempuan"
                         <?= old_val('jenis_kelamin') === 'Perempuan' ? 'checked' : '' ?>>
                  <label class="form-check-label" for="jkPerempuan">
                    <i class="bi bi-gender-female"></i> Perempuan
                  </label>
                </div>
              </div>
              <div class="invalid-feedback d-block" data-error-for="jenis_kelamin" id="errJenisKelamin">
                <?= $errJk !== '' ? htmlspecialchars($errJk, ENT_QUOTES, 'UTF-8') : '' ?>
              </div>
            </div>

            <!-- ===== Nomor HP ===== -->
            <div class="col-lg-6 mb-3">
              <label for="no_hp" class="form-label">
                Nomor HP <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-telephone-fill"></i></span>
                <input type="tel" name="no_hp" id="no_hp"
                       class="<?= cls('no_hp') ?>"
                       placeholder="Contoh: 081234567890"
                       inputmode="tel" maxlength="15" autocomplete="tel"
                       value="<?= htmlspecialchars(old_val('no_hp'), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $errHp !== '' ? 'aria-invalid="true"' : '' ?>>
                <div class="invalid-feedback" data-error-for="no_hp">
                  <?= $errHp !== '' ? htmlspecialchars($errHp, ENT_QUOTES, 'UTF-8') : 'Nomor HP tidak valid.' ?>
                </div>
              </div>
              <!-- EVENT: keyup - penghitung digit nomor HP -->
              <div class="field-meta" id="metaHp">
                <span class="digit-count" id="hpCount">0 digit</span>
                <span class="hint">Diawali +62 atau 0, panjang 10-15 digit</span>
              </div>
            </div>
          </div>

          <!-- ===== Alamat ===== -->
          <div class="mb-3">
            <label for="alamat" class="form-label">
              Alamat <span class="required-star">*</span>
            </label>
            <textarea name="alamat" id="alamat" rows="3"
                      class="<?= cls('alamat') ?>"
                      placeholder="Contoh: Jl. Merdeka No. 10, Kelurahan Ponorogo, Kecamatan Ponorogo, Kabupaten Ponorogo"
                      maxlength="500"
                      <?= $errAlamat !== '' ? 'aria-invalid="true"' : '' ?>><?= htmlspecialchars(old_val('alamat'), ENT_QUOTES, 'UTF-8') ?></textarea>
            <div class="invalid-feedback" data-error-for="alamat">
              <?= $errAlamat !== '' ? htmlspecialchars($errAlamat, ENT_QUOTES, 'UTF-8') : 'Alamat wajib diisi.' ?>
            </div>
          </div>

          <div class="row">
            <!-- ===== Asal Sekolah ===== -->
            <div class="col-lg-6 mb-3">
              <label for="asal_sekolah" class="form-label">
                Asal Sekolah <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-building-fill"></i></span>
                <input type="text" name="asal_sekolah" id="asal_sekolah"
                       class="<?= cls('asal_sekolah') ?>"
                       placeholder="Contoh: SMP Negeri 1 Ponorogo"
                       maxlength="100"
                       value="<?= htmlspecialchars(old_val('asal_sekolah'), ENT_QUOTES, 'UTF-8') ?>"
                       <?= $errSekolah !== '' ? 'aria-invalid="true"' : '' ?>>
                <div class="invalid-feedback" data-error-for="asal_sekolah">
                  <?= $errSekolah !== '' ? htmlspecialchars($errSekolah, ENT_QUOTES, 'UTF-8') : 'Asal sekolah wajib diisi.' ?>
                </div>
              </div>
            </div>

            <!-- ===== Jurusan ===== -->
            <div class="col-lg-6 mb-3">
              <label for="jurusan" class="form-label">
                Pilihan Jurusan <span class="required-star">*</span>
              </label>
              <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-mortarboard-fill"></i></span>
                <select name="jurusan" id="jurusan" class="<?= cls('jurusan', 'form-select') ?>"
                        <?= $errJurusan !== '' ? 'aria-invalid="true"' : '' ?>>
                  <option value="">-- Pilih Jurusan --</option>
                  <option value="RPL" <?= old_val('jurusan') === 'RPL' ? 'selected' : '' ?>>
                    RPL - Rekayasa Perangkat Lunak
                  </option>
                  <option value="TKJ" <?= old_val('jurusan') === 'TKJ' ? 'selected' : '' ?>>
                    TKJ - Teknik Komputer &amp; Jaringan
                  </option>
                </select>
                <div class="invalid-feedback" data-error-for="jurusan">
                  <?= $errJurusan !== '' ? htmlspecialchars($errJurusan, ENT_QUOTES, 'UTF-8') : 'Silakan pilih jurusan.' ?>
                </div>
              </div>
              <!-- EVENT: change - tampilkan info singkat jurusan terpilih -->
              <div class="jurusan-info d-none" id="infoJurusan"></div>
            </div>
          </div>

          <!-- ===== Persetujuan ===== -->
          <div class="form-check agreement mb-4">
            <input class="form-check-input" type="checkbox" id="setuju" name="setuju" value="1">
            <label class="form-check-label" for="setuju">
              Saya menyatakan bahwa seluruh data yang saya isi benar dan siap
              dipertanggungjawabkan. <span class="required-star">*</span>
            </label>
            <div class="invalid-feedback" data-error-for="setuju">Anda harus menyetujui pernyataan ini.</div>
          </div>

          <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end">
            <a href="index.php" class="btn btn-outline-secondary btn-lg">
              <i class="bi bi-arrow-left-circle me-1"></i> Batal
            </a>
            <!-- EVENT: onclick - tombol Daftar (buka modal konfirmasi) -->
            <button type="button" class="btn btn-hero-primary btn-lg" id="btnDaftar">
              <i class="bi bi-send-check-fill me-1"></i> Daftar
            </button>
          </div>
        </form>

      </div>
    </div>
    <?php endif; ?>

    <p class="form-footnote text-center text-muted">
      <i class="bi bi-shield-check me-1"></i>
      Data Anda tersimpan aman di database sekolah dan hanya digunakan untuk keperluan PPDB.
    </p>
  </div>
</section>

<!-- ================= MODAL KONFIRMASI (hanya saat formulir tampil) ================= -->
<?php if ($infoPendaftaran['bisa']): ?>
<div class="modal fade" id="modalKonfirmasi" tabindex="-1" aria-labelledby="modalKonfirmasiLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content modal-confirm">
      <div class="modal-header">
        <h5 class="modal-title" id="modalKonfirmasiLabel">
          <i class="bi bi-clipboard2-check-fill me-2"></i>Konfirmasi Data Pendaftaran
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="modal-lead">Periksa kembali data di bawah ini sebelum dikirim.</p>
        <div class="table-responsive">
          <table class="table table-striped table-bordered align-middle summary-table">
            <tbody id="ringkasanBody">
              <!-- Diisi oleh form.js -->
            </tbody>
          </table>
        </div>
        <div class="alert alert-warning alert-sm mb-0" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          Pastikan data sudah benar. Data yang sudah tersimpan hanya dapat diperbaiki
          melalui panitia PPDB.
        </div>
      </div>
      <div class="modal-footer">
        <!-- EVENT: onclick - Perbaiki Data (tutup modal, data tetap) -->
        <button type="button" class="btn btn-outline-secondary" id="btnPerbaiki" data-bs-dismiss="modal">
          <i class="bi bi-pencil-fill me-1"></i> Perbaiki Data
        </button>
        <!-- EVENT: onclick - Setuju & Kirim (submit ke proses.php) -->
        <button type="button" class="btn btn-hero-primary" id="btnKirim">
          <span id="kirimTeks"><i class="bi bi-check2-all me-1"></i> Setuju &amp; Kirim</span>
          <span id="kirimLoading" class="d-none">
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
            Memproses...
          </span>
        </button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
