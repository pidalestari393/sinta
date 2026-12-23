<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
$m = wajib_mahasiswa();
if (dikirim()) {
    $baru = (string) ($_POST['baru'] ?? '');
    if (!password_verify((string) ($_POST['lama'] ?? ''), $m['password'])) pesan('gagal', 'Password lama salah.');
    elseif (strlen($baru) < 8 || strlen($baru) > 72) pesan('gagal', 'Password baru harus 8 sampai 72 karakter.');
    else {
        q('UPDATE mahasiswa SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_BCRYPT), $m['id']]);
        pesan('sukses', 'Password berhasil diganti.');
    }
    pergi('akun.php');
}
kepala('Akun', 'akun', 'mahasiswa', $m['nama']);
?>
<div class="kisi">
  <section class="panel"><h2>Ganti password</h2>
    <form class="form" method="post"><?= csrf() ?>
      <label class="kolom">Password lama<input type="password" name="lama" required autocomplete="current-password"></label>
      <label class="kolom">Password baru<span class="sandi"><input type="password" name="baru" required minlength="8" maxlength="72" autocomplete="new-password"></span><small>Minimal 8 karakter.</small></label>
      <div><button class="tombol">Simpan password</button></div>
    </form>
  </section>
  <section class="panel"><h2>Data diri</h2>
    <dl class="rinci">
      <div><dt>Nama</dt><dd><?= e($m['nama']) ?></dd></div>
      <div><dt>NIM</dt><dd><?= e($m['nim']) ?></dd></div>
      <div><dt>Program studi</dt><dd><?= e($m['prodi']) ?></dd></div>
      <div><dt>Gmail</dt><dd style="overflow-wrap:anywhere"><?= e($m['email']) ?></dd></div>
    </dl>
  </section>
</div>
<?php kaki();
