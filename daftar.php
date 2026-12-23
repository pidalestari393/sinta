<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
if (isset($_SESSION['mahasiswa'])) pergi('dashboard.php');

if (dikirim()) {
    $nama = isian('nama', 120);
    $nim = isian('nim', 20);
    $prodi = isian('prodi', 80);
    $email = mb_strtolower(isian('email', 150));
    $sandi = (string) ($_POST['password'] ?? '');
    $salah = null;
    if ($nama === '' || $prodi === '') $salah = 'Nama dan program studi wajib diisi.';
    elseif (!preg_match('/^[0-9]{5,20}$/', $nim)) $salah = 'NIM harus berupa 5 sampai 20 angka.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) $salah = 'Gunakan alamat Gmail yang berakhiran @gmail.com.';
    elseif (strlen($sandi) < 8 || strlen($sandi) > 72) $salah = 'Password harus 8 sampai 72 karakter.';
    elseif ($sandi !== ($_POST['ulangi'] ?? '')) $salah = 'Kedua password tidak sama.';
    elseif (satu('SELECT id FROM mahasiswa WHERE email = ? OR nim = ?', [$email, $nim])) $salah = 'Gmail atau NIM ini sudah terdaftar. Silakan masuk.';

    if ($salah) {
        pesan('gagal', $salah);
    } else {
        q('INSERT INTO mahasiswa (nama, nim, prodi, email, password) VALUES (?, ?, ?, ?, ?)',
            [$nama, $nim, $prodi, $email, password_hash($sandi, PASSWORD_BCRYPT)]);
        pesan('sukses', 'Akun berhasil dibuat. Silakan masuk.');
        pergi('masuk.php');
    }
}
html_awal('Daftar');
?>
<main class="masuk">
  <section class="masuk-sisi">
    <a href="index.php"><?= logo() ?></a>
    <div><h2>Mulai dari satu judul.</h2><p>Buat akun sekali, lalu pantau seluruh proses skripsimu sampai nilai sidang keluar.</p></div>
    <small>Sistem Informasi Tugas Akhir</small>
  </section>
  <section class="masuk-form"><div>
    <h1>Daftar akun</h1><p>Khusus mahasiswa.</p>
    <?php daftar_pesan() ?>
    <form class="form" method="post">
      <?= csrf() ?>
      <label class="kolom">Nama lengkap<input name="nama" required maxlength="120" autocomplete="name" value="<?= e(isian('nama')) ?>"></label>
      <label class="kolom">NIM<input name="nim" required inputmode="numeric" pattern="[0-9]{5,20}" title="5 sampai 20 angka" value="<?= e(isian('nim')) ?>"></label>
      <label class="kolom">Program studi<input name="prodi" required maxlength="80" value="<?= e(isian('prodi') ?: 'Teknik Informatika') ?>"></label>
      <label class="kolom">Gmail<input type="email" name="email" required placeholder="nama@gmail.com" autocomplete="email" value="<?= e(isian('email')) ?>"></label>
      <label class="kolom">Password<span class="sandi"><input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></span><small>Minimal 8 karakter. Jangan pakai password Gmail aslimu.</small></label>
      <label class="kolom">Ulangi password<input type="password" name="ulangi" required minlength="8" maxlength="72" autocomplete="new-password"></label>
      <button class="tombol penuh">Daftar</button>
    </form>
    <p class="bawah">Sudah punya akun? <a href="masuk.php">Masuk</a></p>
  </div></section>
</main>
</body>
</html>
