<?php
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
$m = wajib_mahasiswa();
$s = skripsi_mahasiswa((int) $m['id']);
$sd = $s ? sidang_skripsi((int) $s['id']) : null;
$acc = $s ? (int) $s['jumlah_acc'] : 0;
$setuju = $s && $s['status'] === 'disetujui';
$lulus = $sd && $sd['status'] === 'selesai' && $sd['nilai_akhir'] >= NILAI_LULUS;

// Tahap yang sudah selesai, berurutan.
$tahap = [
    ['Judul', (bool) $s, $s ? 'Sudah diajukan' : 'Belum diajukan'],
    ['Pembimbing', $setuju, $setuju ? 'Sudah ditetapkan' : 'Belum ditetapkan'],
    ['Bimbingan', $acc >= MIN_BIMBINGAN, $acc . ' dari ' . MIN_BIMBINGAN . ' disetujui'],
    ['Sidang', $sd && $sd['status'] === 'selesai', $sd ? ['diajukan' => 'Menunggu jadwal', 'dijadwalkan' => 'Sudah dijadwalkan', 'selesai' => 'Selesai'][$sd['status']] : 'Belum mendaftar'],
    ['Nilai', $lulus, $sd && $sd['status'] === 'selesai' ? ($lulus ? 'Lulus' : 'Belum lulus') : 'Belum keluar'],
];

if (!$s) $langkah = ['Ajukan judul skripsimu', 'Siapkan judul, deskripsi singkat, dan proposal PDF.', 'judul.php', 'Ajukan judul'];
elseif ($s['status'] === 'ditolak') $langkah = ['Judulmu perlu diperbaiki', 'Baca catatan admin, lalu kirim ulang judul yang sudah diperbaiki.', 'judul.php', 'Perbaiki judul'];
elseif (!$setuju) $langkah = ['Judul sedang ditinjau', 'Dosen pembimbing akan muncul di sini setelah judul disetujui.', 'judul.php', 'Lihat judul'];
elseif ($sd && $sd['status'] === 'diajukan') $langkah = ['Menunggu jadwal sidang', 'Admin sedang menentukan jadwal dan dosen penguji.', 'sidang.php', 'Lihat pendaftaran'];
elseif ($sd && $sd['status'] === 'dijadwalkan') $langkah = ['Sidang ' . tgl($sd['jadwal'], true), 'Ruang ' . $sd['ruang'] . '. Penguji: ' . $sd['penguji1'] . ' dan ' . $sd['penguji2'] . '.', 'sidang.php', 'Lihat detail sidang'];
elseif ($lulus) $langkah = ['Selamat, kamu lulus sidang!', 'Nilai akhir ' . $sd['nilai_akhir'] . ' dengan grade ' . grade((float) $sd['nilai_akhir']) . '.', 'sidang.php', 'Lihat nilai'];
elseif ($sd) $langkah = ['Kamu perlu sidang ulang', 'Baca catatan penguji, lalu daftar sidang lagi.', 'sidang.php', 'Lihat hasil sidang'];
elseif ($acc >= MIN_BIMBINGAN) $langkah = ['Kamu sudah bisa mendaftar sidang', 'Syarat bimbingan terpenuhi. Siapkan naskah akhir dalam PDF.', 'sidang.php', 'Daftar sidang'];
else $langkah = [(MIN_BIMBINGAN - $acc) . ' bimbingan lagi menuju sidang', 'Pesan jadwal dosen, lalu catat setiap pertemuan.', 'bimbingan.php', 'Catat bimbingan'];

$terbaru = $s ? satu('SELECT r.*, b.topik FROM balasan r JOIN bimbingan b ON b.id = r.bimbingan_id WHERE b.skripsi_id = ? AND r.pengirim <> "mahasiswa" ORDER BY r.id DESC LIMIT 1', [$s['id']]) : null;
$janji = $s ? satu('SELECT j.*, p.slot, d.nama AS dosen FROM jadwal_peserta p JOIN jadwal j ON j.id = p.jadwal_id JOIN dosen d ON d.id = j.dosen_id WHERE p.skripsi_id = ? AND j.selesai >= ? ORDER BY j.mulai LIMIT 1', [$s['id'], date('Y-m-d H:i:s')]) : null;
$cap = $s ? array_column(semua('SELECT tanggal FROM bimbingan WHERE skripsi_id = ? AND status = "disetujui" ORDER BY tanggal, id', [$s['id']]), 'tanggal') : [];
kepala('Halo, ' . explode(' ', $m['nama'])[0], 'dashboard', 'mahasiswa', $m['nama'], $m['nim'] . ' · ' . $m['prodi']);
?>
<ol class="tahap">
  <?php $kini = false; foreach ($tahap as [$n, $beres, $ket]): $kelas = $beres ? 'beres' : (!$kini ? 'kini' : ''); if (!$beres) $kini = true; ?>
  <li class="<?= $kelas ?>"><?= e($n) ?><small><?= e($ket) ?></small></li>
  <?php endforeach ?>
</ol>
<div class="kisi">
  <div class="tumpuk">
    <section class="panel">
      <h2><?= e($langkah[0]) ?></h2>
      <p class="redup" style="margin-bottom:18px"><?= e($langkah[1]) ?></p>
      <a class="tombol" href="<?= $langkah[2] ?>"><?= e($langkah[3]) ?></a>
    </section>
    <?php if ($janji): ?>
    <section class="panel">
      <h2>Bimbingan berikutnya</h2>
      <p><strong><?= tgl($janji['mulai']) ?>, <?= jam_slot(slot_jadwal($janji)[$janji['slot']]) ?> WIB</strong></p>
      <p class="redup" style="margin-bottom:14px"><?= e($janji['dosen']) ?> · <?= tempat($janji['tempat']) ?></p>
      <a href="jadwal.php">Buka jadwal</a>
    </section>
    <?php endif;
    if ($terbaru): ?>
    <section class="panel">
      <h2>Balasan terbaru</h2>
      <small class="redup"><?= e($terbaru['nama']) ?> · <?= e($terbaru['topik']) ?> · <?= tgl($terbaru['dibuat'], true) ?></small>
      <p class="teks" style="margin:8px 0 14px"><?= e($terbaru['isi']) ?></p>
      <a href="bimbingan.php">Buka percakapan</a>
    </section>
    <?php endif;
    if ($s): ?>
    <section class="panel">
      <div class="baris" style="margin-bottom:14px"><h2 style="font-size:1.15rem">Skripsiku</h2><?= lencana($s['status']) ?></div>
      <p class="judul-skripsi"><?= e($s['judul']) ?></p>
      <dl class="rinci" style="margin-top:14px">
        <div><dt>Pembimbing 1</dt><dd><?= e($s['pembimbing1'] ?? 'Belum ditetapkan') ?></dd></div>
        <div><dt>Pembimbing 2</dt><dd><?= e($s['pembimbing2'] ?? 'Belum ditetapkan') ?></dd></div>
      </dl>
    </section>
    <?php endif ?>
  </div>
  <?= kartu_stempel($cap, $m['nama']) ?>
</div>
<?php kaki();
