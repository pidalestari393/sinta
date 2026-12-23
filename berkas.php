<?php
// Menampilkan berkas hanya kepada pemiliknya, dosennya, atau admin.
require __DIR__ . '/inc/inti.php';
$sql = [
    'skripsi'   => 'SELECT berkas, mahasiswa_id, pembimbing1_id, pembimbing2_id FROM skripsi WHERE id = ?',
    'bimbingan' => 'SELECT b.berkas, s.mahasiswa_id, s.pembimbing1_id, s.pembimbing2_id FROM bimbingan b JOIN skripsi s ON s.id = b.skripsi_id WHERE b.id = ?',
    'balasan'   => 'SELECT r.berkas, s.mahasiswa_id, s.pembimbing1_id, s.pembimbing2_id FROM balasan r JOIN bimbingan b ON b.id = r.bimbingan_id JOIN skripsi s ON s.id = b.skripsi_id WHERE r.id = ?',
    'sidang'    => 'SELECT d.berkas, s.mahasiswa_id, s.pembimbing1_id, s.pembimbing2_id, d.penguji1_id, d.penguji2_id FROM sidang d JOIN skripsi s ON s.id = d.skripsi_id WHERE d.id = ?',
];
$jenis = is_string($_GET['jenis'] ?? null) ? $_GET['jenis'] : '';
$id = is_string($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$b = isset($sql[$jenis]) ? satu($sql[$jenis], [$id]) : null;
$dosen = (int) ($_SESSION['dosen'] ?? 0);
$milik_dosen = $b && $dosen && in_array($dosen, array_map('intval', [$b['pembimbing1_id'], $b['pembimbing2_id'], $b['penguji1_id'] ?? 0, $b['penguji2_id'] ?? 0]), true);
$boleh = $b && (isset($_SESSION['admin']) || $milik_dosen || (int) ($_SESSION['mahasiswa'] ?? 0) === (int) $b['mahasiswa_id']);
$jalur = $boleh && $b['berkas'] ? AKAR . '/uploads/' . basename($b['berkas']) : '';
if (!$jalur || !is_file($jalur)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
$word = str_ends_with($jalur, '.docx');
header('Content-Type: ' . ($word ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/pdf'));
header('Content-Length: ' . filesize($jalur));
header('Content-Disposition: ' . ($word ? 'attachment' : 'inline') . '; filename="' . $jenis . '-' . $id . ($word ? '.docx' : '.pdf') . '"');
header('Cache-Control: private, no-store');
readfile($jalur);
