<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
if (isset($_SESSION['mahasiswa'])) pergi('dashboard.php');

if (dikirim()) {
    $email = mb_strtolower(isian('email', 150));
    $kunci = kunci_login('mahasiswa', $email);
    if (login_diblokir($kunci)) {
        pesan('gagal', 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.');
    } else {
        $m = satu('SELECT id, password FROM mahasiswa WHERE email = ?', [$email]);
        if ($m && password_verify((string) ($_POST['password'] ?? ''), $m['password'])) {
            login_berhasil($kunci, 'mahasiswa', (int) $m['id']);
            pergi('dashboard.php');
        }
        login_gagal($kunci);
        pesan('gagal', 'Gmail atau password salah.');
    }
}
html_awal('Masuk');
?>
<main class="masuk">
  <section class="masuk-sisi">
    <a href="index.php"><?= logo() ?></a>
    <div><h2>Lanjutkan skripsimu.</h2><p>Lihat catatan dosen terakhir dan langkah berikutnya yang perlu dikerjakan.</p></div>
    <small>Sistem Informasi Tugas Akhir</small>
  </section>
  <section class="masuk-form"><div>
    <h1>Masuk</h1><p>Gunakan Gmail dan password yang kamu daftarkan.</p>
    <?php daftar_pesan() ?>
    <form class="form" method="post">
      <?= csrf() ?>
      <label class="kolom">Gmail<input type="email" name="email" required autocomplete="email" value="<?= e(isian('email')) ?>"></label>
      <label class="kolom">Password<span class="sandi"><input type="password" name="password" required autocomplete="current-password"></span></label>
      <button class="tombol penuh">Masuk</button>
    </form>
    <p class="bawah">Belum punya akun? <a href="daftar.php">Daftar dulu</a><br>Lupa password? Hubungi admin prodi untuk mengaturnya ulang.<br><a href="dosen/masuk.php">Masuk sebagai dosen</a> · <a href="admin/masuk.php">admin</a></p>
  </div></section>
</main>
</body>
</html>
