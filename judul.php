<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
$m = wajib_mahasiswa();
$s = skripsi_mahasiswa((int) $m['id']);
$bisa_ubah = !$s || $s['status'] !== 'disetujui';

if (dikirim()) {
    $judul = isian('judul', 300);
    $bidang = isian('bidang', 100);
    $desk = isian('deskripsi', 3000);
    try {
        if (!$bisa_ubah) throw new Galat('Judul yang sudah disetujui tidak bisa diubah.');
        if (mb_strlen($judul) < 15) throw new Galat('Judul terlalu pendek. Tulis minimal 15 karakter.');
        if ($bidang === '' || $desk === '') throw new Galat('Bidang dan deskripsi wajib diisi.');
        $berkas = simpan_pdf('berkas', !$s);
        if ($s) {
            q('UPDATE skripsi SET judul = ?, bidang = ?, deskripsi = ?, berkas = ?, status = "menunggu", catatan = NULL WHERE id = ? AND status <> "disetujui"',
                [$judul, $bidang, $desk, $berkas ?? $s['berkas'], $s['id']]);
            if ($berkas) hapus_pdf($s['berkas']);
        } else {
            q('INSERT INTO skripsi (mahasiswa_id, judul, bidang, deskripsi, berkas) VALUES (?, ?, ?, ?, ?)', [$m['id'], $judul, $bidang, $desk, $berkas]);
        }
        pesan('sukses', 'Judul terkirim dan sedang menunggu persetujuan.');
        pergi('judul.php');
    } catch (Galat $x) {
        pesan('gagal', $x->getMessage());
    }
}
$isi = fn(string $k) => e($_SERVER['REQUEST_METHOD'] === 'POST' ? isian($k) : ($s[$k] ?? ''));
kepala('Judul skripsi', 'judul', 'mahasiswa', $m['nama'], $s ? '' : 'Satu mahasiswa mengajukan satu judul. Judul masih bisa diubah sebelum disetujui.');
if ($s): ?>
<section class="panel" style="margin-bottom:20px">
  <div class="baris"><?= lencana($s['status']) ?><?= tautan_pdf('skripsi', (int) $s['id'], 'Buka proposal') ?></div>
  <p class="judul-skripsi" style="margin:14px 0 4px"><?= e($s['judul']) ?></p>
  <p class="redup"><?= e($s['bidang']) ?></p>
  <p class="teks" style="margin-top:14px"><?= e($s['deskripsi']) ?></p>
  <?php if ($s['catatan']): ?><p class="catatan" style="margin-top:16px"><strong>Catatan admin:</strong> <?= e($s['catatan']) ?></p><?php endif ?>
  <?php if ($s['status'] === 'disetujui'): ?>
  <dl class="rinci" style="margin-top:14px">
    <div><dt>Pembimbing 1</dt><dd><?= e($s['pembimbing1']) ?></dd></div>
    <div><dt>Pembimbing 2</dt><dd><?= e($s['pembimbing2']) ?></dd></div>
  </dl>
  <?php endif ?>
</section>
<?php endif;
if ($bisa_ubah): ?>
<section class="panel">
  <h2><?= $s ? 'Ubah pengajuan' : 'Ajukan judul' ?></h2>
  <form class="form" method="post" enctype="multipart/form-data">
    <?= csrf() ?>
    <label class="kolom">Judul skripsi<textarea name="judul" required minlength="15" maxlength="300" style="min-height:84px"><?= $isi('judul') ?></textarea></label>
    <label class="kolom">Bidang penelitian<input name="bidang" required maxlength="100" placeholder="Contoh: Pengembangan Mobile" value="<?= $isi('bidang') ?>"></label>
    <label class="kolom">Deskripsi singkat<textarea name="deskripsi" required maxlength="3000"><?= $isi('deskripsi') ?></textarea><small>Jelaskan masalah, metode, dan hasil yang ingin dicapai.</small></label>
    <label class="kolom">Proposal PDF<input type="file" name="berkas" accept="application/pdf,.pdf" data-maks="<?= MAKS_UNGGAH ?>" <?= $s ? '' : 'required' ?>><small>Maksimal <?= MAKS_UNGGAH ?> MB.<?= $s ? ' Kosongkan jika berkas tidak berubah.' : '' ?></small></label>
    <div><button class="tombol"><?= $s ? 'Kirim perubahan' : 'Ajukan judul' ?></button></div>
  </form>
</section>
<?php endif;
kaki();
