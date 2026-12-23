<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
$m = wajib_mahasiswa();
$s = skripsi_mahasiswa((int) $m['id']);
$aktif = $s && $s['status'] === 'disetujui';
$kini = date('Y-m-d H:i:s');

if (dikirim()) {
    try {
        if (!$aktif) throw new Galat('Jadwal dibuka setelah judulmu disetujui.');
        if (isian('aksi') === 'batal') {
            $n = q('DELETE p FROM jadwal_peserta p JOIN jadwal j ON j.id = p.jadwal_id WHERE p.jadwal_id = ? AND p.skripsi_id = ? AND j.selesai > ?', [(int) isian('id'), $s['id'], $kini])->rowCount();
            if (!$n) throw new Galat('Pesanan ini tidak bisa dibatalkan.');
            pesan('sukses', 'Pesanan jadwal dibatalkan.');
        } else {
            if (isian('keperluan') === '') throw new Galat('Tulis apa yang ingin dibahas.');
            db()->beginTransaction();
            // Kunci baris jadwal supaya kuota tidak terlampaui saat dua mahasiswa memesan bersamaan.
            $j = satu('SELECT * FROM jadwal WHERE id = ? AND dosen_id IN (?, ?) AND selesai > ? FOR UPDATE', [(int) isian('id'), $s['pembimbing1_id'], $s['pembimbing2_id'], $kini]);
            if (!$j) throw new Galat('Jadwal ini sudah tidak tersedia.');
            if (satu('SELECT id FROM jadwal_peserta WHERE jadwal_id = ? AND skripsi_id = ?', [$j['id'], $s['id']])) throw new Galat('Kamu sudah memesan jadwal ini.');
            $no = (int) isian('slot');
            $slot = slot_jadwal($j)[$no] ?? null;
            if (!$slot) throw new Galat('Pilih slot waktu terlebih dahulu.');
            if ($slot[1] <= time()) throw new Galat('Slot ini sudah lewat. Pilih slot lain.');
            if (satu('SELECT id FROM jadwal_peserta WHERE jadwal_id = ? AND slot = ?', [$j['id'], $no])) throw new Galat('Slot ini sudah diambil mahasiswa lain. Pilih slot lain.');
            q('INSERT INTO jadwal_peserta (jadwal_id, skripsi_id, slot, keperluan) VALUES (?, ?, ?, ?)', [$j['id'], $s['id'], $no, isian('keperluan', 200)]);
            db()->commit();
            pesan('sukses', 'Slot ' . jam_slot($slot) . ' WIB berhasil dipesan.');
        }
    } catch (Galat $x) {
        if (db()->inTransaction()) db()->rollBack();
        pesan('gagal', $x->getMessage());
    }
    pergi('jadwal.php');
}

kepala('Jadwal bimbingan', 'jadwal', 'mahasiswa', $m['nama'], 'Pilih waktu yang dibuka dosen pembimbingmu.');
if (!$aktif): ?>
<section class="panel kosong"><p>Jadwal dibuka setelah judulmu disetujui dan pembimbing ditetapkan.</p><a class="tombol" href="judul.php">Lihat judul</a></section>
<?php kaki(); exit; endif;
$daftar = semua('SELECT j.*, d.nama AS dosen, p.keperluan, p.slot
    FROM jadwal j JOIN dosen d ON d.id = j.dosen_id LEFT JOIN jadwal_peserta p ON p.jadwal_id = j.id AND p.skripsi_id = ?
    WHERE j.dosen_id IN (?, ?) AND j.selesai > ? ORDER BY j.mulai', [$s['id'], $s['pembimbing1_id'], $s['pembimbing2_id'], $kini]);
$terisi = [];
if ($daftar) {
    foreach (semua('SELECT jadwal_id, slot FROM jadwal_peserta WHERE jadwal_id IN (' . implode(',', array_map('intval', array_column($daftar, 'id'))) . ')') as $t) $terisi[$t['jadwal_id']][] = (int) $t['slot'];
}
if (!$daftar): ?>
<section class="panel kosong"><p>Dosen pembimbingmu belum membuka jadwal. Coba cek lagi nanti.</p></section>
<?php endif ?>
<div class="tumpuk">
<?php foreach ($daftar as $j): $pesan = $j['keperluan'] !== null; $semua_slot = slot_jadwal($j); $ambil = $terisi[$j['id']] ?? [];
    $sisa = count(array_filter($semua_slot, fn($w, $i) => $w[1] > time() && !in_array($i, $ambil, true), ARRAY_FILTER_USE_BOTH)); ?>
<section class="panel">
  <div class="baris"><p class="judul-skripsi"><?= rentang_waktu($j) ?></p><span class="lencana <?= $pesan ? 'l-disetujui' : ($sisa < 1 ? 'l-ditolak' : '') ?>"><?= $pesan ? 'Sudah dipesan' : ($sisa < 1 ? 'Penuh' : 'Sisa ' . $sisa . ' slot') ?></span></div>
  <p class="redup"><?= $j['mulai'] <= $kini ? '<strong>Sedang berlangsung</strong> · ' : '' ?><?= e($j['dosen']) ?> · <?= tempat($j['tempat']) ?></p>
  <?php if ($j['catatan']): ?><p class="catatan" style="margin-top:12px"><?= e($j['catatan']) ?></p><?php endif;
  if ($pesan): ?>
  <div class="baris" style="margin-top:14px"><p><strong>Slotmu: <?= jam_slot($semua_slot[$j['slot']]) ?> WIB</strong><br>Yang dibahas: <?= e($j['keperluan']) ?></p>
  <form method="post" data-yakin="Batalkan pesanan jadwal ini?"><?= csrf() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= $j['id'] ?>"><button class="tombol bahaya kecil">Batalkan</button></form></div>
  <?php elseif ($sisa > 0): ?>
  <form class="balas" method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $j['id'] ?>">
    <fieldset class="slot"><legend>Pilih slot waktu</legend>
      <?php foreach ($semua_slot as $i => $w): $ada = in_array($i, $ambil, true); $lewat = $w[1] <= time(); ?>
      <label><input type="radio" name="slot" value="<?= $i ?>" required<?= $ada || $lewat ? ' disabled' : '' ?>><span><?= jam_slot($w) ?><small><?= $ada ? 'Terisi' : ($lewat ? 'Sudah lewat' : 'Kosong') ?></small></span></label>
      <?php endforeach ?>
    </fieldset>
    <input name="keperluan" required maxlength="200" aria-label="Yang ingin dibahas" placeholder="Yang ingin dibahas, misalnya revisi Bab 2"><button class="tombol">Ambil slot</button></form>
  <?php endif ?>
</section>
<?php endforeach ?>
</div>
<?php kaki();
