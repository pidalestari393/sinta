<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
require __DIR__ . '/inc/bimbingan.php';
$m = wajib_mahasiswa();
$s = skripsi_mahasiswa((int) $m['id']);
$aktif = $s && $s['status'] === 'disetujui';

if (dikirim() && $aktif) {
    if (isian('aksi') === 'balas') {
        $b = satu('SELECT id, status FROM bimbingan WHERE id = ? AND skripsi_id = ?', [(int) isian('id'), $s['id']]);
        try {
            // File perbaikan mengembalikan bimbingan ke antrean dosen.
            if ($b && kirim_balasan((int) $b['id'], 'mahasiswa', $m['nama']) && $b['status'] === 'revisi') {
                q('UPDATE bimbingan SET status = "menunggu" WHERE id = ? AND status = "revisi"', [$b['id']]);
                pesan('info', 'File perbaikan masuk lagi ke antrean dosen untuk diperiksa.');
            }
        } catch (Galat $x) {
            pesan('gagal', $x->getMessage());
        }
        pergi('bimbingan.php');
    }
    if (isian('aksi') === 'hapus') {
        $b = satu('SELECT * FROM bimbingan WHERE id = ? AND skripsi_id = ? AND status = "menunggu" AND NOT EXISTS (SELECT 1 FROM balasan WHERE bimbingan_id = bimbingan.id)', [(int) isian('id'), $s['id']]);
        if ($b) {
            q('DELETE FROM bimbingan WHERE id = ?', [$b['id']]);
            hapus_pdf($b['berkas']);
            pesan('sukses', 'Catatan bimbingan dihapus.');
        }
        pergi('bimbingan.php');
    }
    try {
        $p = (int) isian('pembimbing');
        $t = isian('tanggal', 10);
        $d = DateTime::createFromFormat('!Y-m-d', $t);
        if ($p !== 1 && $p !== 2) throw new Galat('Pilih dosen pembimbing.');
        if (!$d || $d->format('Y-m-d') !== $t || $t > date('Y-m-d')) throw new Galat('Tanggal bimbingan tidak sah atau belum terjadi.');
        if (isian('topik') === '' || isian('uraian') === '') throw new Galat('Topik dan hasil bimbingan wajib diisi.');
        $berkas = simpan_pdf('berkas', false);
        q('INSERT INTO bimbingan (skripsi_id, pembimbing, tanggal, topik, uraian, berkas) VALUES (?, ?, ?, ?, ?, ?)',
            [$s['id'], $p, $t, isian('topik', 200), isian('uraian', 3000), $berkas]);
        pesan('sukses', 'Bimbingan tercatat dan menunggu persetujuan.');
        pergi('bimbingan.php');
    } catch (Galat $x) {
        pesan('gagal', $x->getMessage());
    }
}

kepala('Bimbingan', 'bimbingan', 'mahasiswa', $m['nama'], 'Minimal ' . MIN_BIMBINGAN . ' bimbingan disetujui sebelum mendaftar sidang.');
if (!$aktif): ?>
<section class="panel kosong"><p>Bimbingan dibuka setelah judulmu disetujui dan pembimbing ditetapkan.</p><a class="tombol" href="judul.php">Lihat judul</a></section>
<?php kaki(); exit; endif;
$daftar = semua('SELECT * FROM bimbingan WHERE skripsi_id = ? ORDER BY tanggal DESC, id DESC', [$s['id']]);
$balasan = ambil_balasan(array_column($daftar, 'id'));
$buka = hitung('SELECT COUNT(*) FROM jadwal j WHERE j.dosen_id IN (?, ?) AND j.selesai > ? AND NOT EXISTS (SELECT 1 FROM jadwal_peserta p WHERE p.jadwal_id = j.id AND p.skripsi_id = ?)
    AND (SELECT COUNT(*) FROM jadwal_peserta x WHERE x.jadwal_id = j.id) < j.kuota', [$s['pembimbing1_id'], $s['pembimbing2_id'], date('Y-m-d H:i:s'), $s['id']]);
$cap = array_reverse(array_column(array_filter($daftar, fn($b) => $b['status'] === 'disetujui'), 'tanggal'));
if ($buka): ?>
<section class="panel baris" style="margin-bottom:20px;align-items:center"><p><strong><?= $buka ?> jadwal bimbingan dibuka dosenmu.</strong><br><span class="redup">Ajukan bimbingan dengan mengambil slot waktu yang kosong.</span></p><a class="tombol" href="jadwal.php">Ajukan bimbingan</a></section>
<?php endif ?>
<div class="kisi">
  <div class="tumpuk">
    <section class="panel">
      <h2>Catat bimbingan baru</h2>
      <form class="form dua" method="post" enctype="multipart/form-data">
        <?= csrf() ?>
        <label class="kolom">Pembimbing<select name="pembimbing" required>
          <option value="1">1. <?= e($s['pembimbing1']) ?></option>
          <option value="2"<?= isian('pembimbing') === '2' ? ' selected' : '' ?>>2. <?= e($s['pembimbing2']) ?></option>
        </select></label>
        <label class="kolom">Tanggal<input type="date" name="tanggal" required max="<?= date('Y-m-d') ?>" value="<?= e(isian('tanggal') ?: date('Y-m-d')) ?>"></label>
        <label class="kolom lebar">Topik<input name="topik" required maxlength="200" placeholder="Contoh: Revisi rumusan masalah Bab 1" value="<?= e(isian('topik')) ?>"></label>
        <label class="kolom lebar">Hasil bimbingan<textarea name="uraian" required maxlength="3000"><?= e(isian('uraian')) ?></textarea></label>
        <label class="kolom lebar">Lampiran PDF (opsional)<input type="file" name="berkas" accept="application/pdf,.pdf" data-maks="<?= MAKS_UNGGAH ?>"><small>Maksimal <?= MAKS_UNGGAH ?> MB.</small></label>
        <div class="lebar"><button class="tombol">Simpan bimbingan</button></div>
      </form>
    </section>
    <section class="panel">
      <h2>Riwayat bimbingan</h2>
      <?php if (!$daftar): ?><p class="redup">Belum ada catatan. Bimbingan pertamamu akan muncul di sini.</p><?php else: ?>
      <ul class="catat">
        <?php foreach ($daftar as $b): ?>
        <li>
          <div class="baris"><strong><?= e($b['topik']) ?></strong><?= lencana($b['status']) ?></div>
          <small class="redup"><?= tgl($b['tanggal']) ?> · <?= e($s['pembimbing' . $b['pembimbing']]) ?></small>
          <p class="teks"><?= e($b['uraian']) ?></p>
          <?php if ($b['catatan']): ?><p class="catatan"><strong>Catatan:</strong> <?= e($b['catatan']) ?></p><?php endif ?>
          <div class="baris">
            <?= $b['berkas'] ? tautan_pdf('bimbingan', (int) $b['id'], 'Buka lampiran') : '<span></span>' ?>
            <?php if ($b['status'] === 'menunggu' && empty($balasan[$b['id']])): ?>
            <form method="post" data-yakin="Hapus catatan bimbingan ini?"><?= csrf() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="tombol bahaya kecil">Hapus</button></form>
            <?php endif ?>
          </div>
          <?= percakapan($balasan[$b['id']] ?? [], (int) $b['id'], 'mahasiswa', $b['status'] === 'revisi' ? 'Kirim file yang sudah diperbaiki, PDF atau Word' : 'Lampirkan file PDF atau Word (opsional)') ?>
        </li>
        <?php endforeach ?>
      </ul>
      <?php endif ?>
    </section>
  </div>
  <?= kartu_stempel($cap, $m['nama']) ?>
</div>
<?php kaki();
