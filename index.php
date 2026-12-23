<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
html_awal('Sistem Informasi Tugas Akhir', 'depan');
$contoh = ['2026-09-07', '2026-09-18', '2026-10-02', '2026-10-15', '2026-11-03'];
?>
<div class="lebar-isi">
  <header class="nav-depan">
    <?= logo() ?>
    <nav aria-label="Akun">
      <?php if (isset($_SESSION['mahasiswa'])): ?>
        <a class="tombol kuning" href="dashboard.php">Buka beranda</a>
      <?php else: ?>
        <a href="masuk.php">Masuk</a><a class="tombol kuning" href="daftar.php">Daftar</a>
      <?php endif ?>
    </nav>
  </header>
  <section class="pembuka">
    <div>
      <h1>Skripsi jalan terus, dari judul sampai sidang.</h1>
      <p>Ajukan judul, dapatkan dua dosen pembimbing, kumpulkan catatan bimbingan, lalu lihat jadwal dan nilai sidang di satu tempat.</p>
      <div class="aksi">
        <a class="tombol kuning" href="daftar.php">Buat akun mahasiswa</a>
        <a class="tombol garis" href="masuk.php">Saya sudah punya akun</a>
      </div>
    </div>
    <?= kartu_stempel($contoh, 'Contoh Mahasiswa') ?>
  </section>
</div>
<section class="alur">
  <div class="lebar-isi">
    <h2>Lima tahap menuju kelulusan</h2>
    <ol>
      <li><span>1</span><h3>Unggah judul</h3><p>Isi judul dan deskripsi singkat, lalu lampirkan proposal dalam bentuk PDF.</p></li>
      <li><span>2</span><h3>Dapat pembimbing</h3><p>Saat judul disetujui, admin menetapkan pembimbing 1 dan pembimbing 2.</p></li>
      <li><span>3</span><h3>Bimbingan</h3><p>Catat setiap pertemuan, lalu dosen menyetujui atau membalasnya. Minimal <?= MIN_BIMBINGAN ?> bimbingan harus disetujui sebelum mendaftar sidang.</p></li>
      <li><span>4</span><h3>Sidang</h3><p>Unggah naskah akhir, lalu lihat jadwal, ruang, serta penguji 1 dan penguji 2.</p></li>
      <li><span>5</span><h3>Nilai</h3><p>Lihat nilai dari pembimbing dan penguji, nilai akhir, serta catatan revisi.</p></li>
    </ol>
  </div>
</section>
<footer class="kaki-depan"><div class="lebar-isi baris"><span>SINTA, Sistem Informasi Tugas Akhir</span><a href="dosen/masuk.php">Masuk dosen</a></div></footer>
</body>
</html>
