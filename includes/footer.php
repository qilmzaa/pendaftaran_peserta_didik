<?php
/**
 * includes/footer.php
 * Bagian bawah setiap halaman: footer + Bootstrap JS (lokal) + script aplikasi.
 */
?>
<!-- ================= FOOTER ================= -->
<footer class="app-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4 col-md-6">
        <div class="footer-brand d-flex align-items-center gap-2 mb-2">
          <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
          <strong>SMK PGRI 2 Ponorogo</strong>
        </div>
        <p class="footer-text">
          Sekolah Menengah Kejuruan unggulan yang membentuk lulusan
          berkarakter, kompeten, dan siap kerja maupun melanjutkan studi.
        </p>
      </div>
      <div class="col-lg-4 col-md-6">
        <h6 class="footer-title">Tautan Cepat</h6>
        <ul class="footer-links">
          <li><a href="index.php"><i class="bi bi-chevron-right"></i> Beranda</a></li>
          <li><a href="index.php#informasi"><i class="bi bi-chevron-right"></i> Informasi PPDB</a></li>
          <li><a href="index.php#jurusan"><i class="bi bi-chevron-right"></i> Pilihan Jurusan</a></li>
          <li><a href="daftar.php"><i class="bi bi-chevron-right"></i> Formulir Pendaftaran</a></li>
        </ul>
      </div>
      <div class="col-lg-4 col-md-12">
        <h6 class="footer-title">Hubungi Kami</h6>
        <ul class="footer-contact">
          <li><i class="bi bi-geo-alt-fill"></i> Jl. Raya Ponorogo - Solo KM. 5, Ponorogo, Jawa Timur</li>
          <li><i class="bi bi-telephone-fill"></i> (0353) 4712345</li>
          <li><i class="bi bi-envelope-fill"></i> ppdb@smkpgri2ponorogo.sch.id</li>
        </ul>
      </div>
    </div>
    <hr class="footer-divider">
    <div class="footer-bottom">
      &copy; <?= date('Y') ?> SMK PGRI 2 Ponorogo. Hak cipta dilindungi undang-undang.
    </div>
  </div>
</footer>

<!-- Bootstrap 5 JS bundle (lokal) -->
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- JavaScript aplikasi -->
<script src="assets/js/form.js"></script>
</body>
</html>
