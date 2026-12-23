<?php
// Mengirim isi percakapan terbaru sebagai JSON untuk pembaruan otomatis (lihat assets/app.js).
define('BASE', isset($_GET['naik']) ? '../' : '');
require __DIR__ . '/inc/inti.php';
require __DIR__ . '/inc/tampilan.php';
require __DIR__ . '/inc/bimbingan.php';
$peran = isset($_SESSION['admin']) ? 'admin' : (isset($_SESSION['dosen']) ? 'dosen' : (isset($_SESSION['mahasiswa']) ? 'mahasiswa' : ''));
$saya = (int) ($_SESSION[$peran] ?? 0);
session_write_close();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!$peran) {
    http_response_code(401);
    exit('{}');
}
$id = array_slice(array_filter(array_map('intval', explode(',', is_string($_GET['id'] ?? null) ? $_GET['id'] : ''))), 0, 100);
if (!$id) exit('{}');

// Hanya percakapan yang memang boleh dilihat akun ini.
$sql = 'SELECT b.id FROM bimbingan b JOIN skripsi s ON s.id = b.skripsi_id WHERE b.id IN (' . implode(',', array_fill(0, count($id), '?')) . ')';
$isi = $id;
if ($peran !== 'admin') {
    $sql .= $peran === 'dosen' ? ' AND ' . ID_DOSEN_BIMBINGAN . ' = ?' : ' AND s.mahasiswa_id = ?';
    $isi[] = $saya;
}
$boleh = array_column(semua($sql, $isi), 'id');
$balasan = ambil_balasan($boleh);
$hasil = [];
foreach ($boleh as $b) $hasil[$b] = isi_obrolan($balasan[$b] ?? [], $peran);
echo json_encode((object) $hasil, JSON_UNESCAPED_UNICODE);
