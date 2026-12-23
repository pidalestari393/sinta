<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
$m = wajib_mahasiswa();
$s = skripsi_mahasiswa((int) $m['id']);
$sd = $s ? sidang_skripsi((int) $s['id']) : null;
$syarat = $s && $s['status'] === 'disetujui' && $s['jumlah_acc'] >= MIN_BIMBINGAN;
$ulang = $sd && $sd['status'] === 'selesai' && $sd['nilai_akhir'] < NILAI_LULUS;
$bisa_daftar = $syarat && (!$sd || $ulang);

if (dikirim()) {
    try {
        if (!$bisa_daftar) throw new Galat('Kamu belum bisa mendaftar sidang.');
        $berkas = simpan_pdf('berkas', true);
        if ($ulang) {
            q('UPDATE sidang SET berkas = ?, status = "diajukan", jadwal = NULL, ruang = NULL, penguji1_id = NULL, penguji2_id = NULL,
               nilai_pembimbing1 = NULL, nilai_pembimbing2 = NULL, nilai_penguji1 = NULL, nilai_penguji2 = NULL, nilai_akhir = NULL, catatan = NULL WHERE id = ?', [$berkas, $sd['id']]);
            hapus_pdf($sd['berkas']);
        } else {
            q('INSERT INTO sidang (skripsi_id, berkas) VALUES (?, ?)', [$s['id'], $berkas]);
        }
        pesan('sukses', 'Pendaftaran sidang terkirim. Tunggu jadwal dari admin.');
    } catch (Galat $x) {
        pesan('gagal', $x->getMessage());
    }
    pergi('sidang.php');
}

kepala('Sidang & nilai', 'sidang', 'mahasiswa', $m['nama']);
if ($sd): ?>
<section class="panel" style="margin-bottom:20px">
  <div class="baris" style="margin-bottom:14px"><h2 style="font-size:1.15rem">Jadwal sidang</h2><?= lencana($sd['status']) ?></div>
  <?php if ($sd['status'] === 'diajukan'): ?>
  <p class="redup">Pendaftaranmu sudah masuk. Jadwal, ruang, dan penguji akan muncul di sini.</p>
  <?php else: ?>
  <dl class="rinci">
    <div><dt>Waktu</dt><dd><?= tgl($sd['jadwal'], true) ?> WIB</dd></div>
    <div><dt>Ruang</dt><dd><?= e($sd['ruang']) ?></dd></div>
    <div><dt>Penguji 1</dt><dd><?= e($sd['penguji1']) ?></dd></div>
    <div><dt>Penguji 2</dt><dd><?= e($sd['penguji2']) ?></dd></div>
  </dl>
  <?php endif ?>
  <p style="margin-top:14px"><?= tautan_pdf('sidang', (int) $sd['id'], 'Buka naskah sidang') ?></p>
</section>
<?php if ($sd['status'] === 'selesai'): ?>
<section class="panel" style="margin-bottom:20px">
  <h2>Hasil sidang</h2>
  <?= rincian_nilai($sd, $s) ?>
  <?php if ($sd['catatan']): ?><p class="catatan" style="margin-top:18px"><strong>Catatan penguji:</strong> <?= e($sd['catatan']) ?></p><?php endif ?>
</section>
<?php endif; endif;
if ($bisa_daftar): ?>
<section class="panel">
  <h2><?= $ulang ? 'Daftar sidang ulang' : 'Daftar sidang' ?></h2>
  <form class="form" method="post" enctype="multipart/form-data">
    <?= csrf() ?>
    <label class="kolom">Naskah skripsi PDF<input type="file" name="berkas" accept="application/pdf,.pdf" data-maks="<?= MAKS_UNGGAH ?>" required><small>Maksimal <?= MAKS_UNGGAH ?> MB.<?= $ulang ? ' Hasil sidang sebelumnya akan diganti.' : '' ?></small></label>
    <div><button class="tombol">Daftar sidang</button></div>
  </form>
</section>
<?php elseif (!$sd): ?>
<section class="panel kosong">
  <p>Pendaftaran sidang dibuka setelah <?= MIN_BIMBINGAN ?> bimbingan disetujui. Saat ini baru <?= (int) ($s['jumlah_acc'] ?? 0) ?>.</p>
  <a class="tombol" href="bimbingan.php">Buka bimbingan</a>
</section>
<?php endif;
kaki();
