# SINTA - Sistem Informasi Tugas Akhir

PHP 8.0 ke atas + MySQL/MariaDB. Tidak perlu Composer atau npm.

## Menjalankan di komputer (XAMPP)

1. Salin folder `sinta` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin, buat database bernama `sinta`.
4. Pilih database itu, buka tab **Import**, pilih `database/sinta.sql`, lalu klik Import.
5. Buka http://localhost/sinta

## Memasang di hosting (cPanel)

1. **MySQL Databases**: buat database dan user, lalu hubungkan keduanya dengan ALL PRIVILEGES.
2. **phpMyAdmin**: pilih database tadi, Import `database/sinta.sql`.
3. **File Manager**: unggah isi folder `sinta` ke `public_html`, termasuk berkas `.htaccess`.
4. Ubah `inc/config.php`: isi DB_NAMA, DB_USER, dan DB_PASS.
5. **Select PHP Version**: pilih PHP 8.0 ke atas.
6. Aktifkan SSL (HTTPS).
7. Masuk ke `/admin/masuk.php`, lalu **ganti password admin** dan data dosen contoh.

Jika hosting memakai Nginx, `.htaccess` tidak berlaku. Tutup akses ke `inc/`, `uploads/`, dan `database/` lewat pengaturan server.

## Alamat masuk

- Mahasiswa: `/masuk.php` (daftar dulu di `/daftar.php`)
- Dosen: `/dosen/masuk.php` (NIDN + password yang diatur admin di menu Dosen)
- Admin: `/admin/masuk.php`

Sudah memasang versi lama? Import `database/pembaruan-dosen.sql` lalu `database/pembaruan-jadwal.sql`, masing-masing satu kali. Lewati yang sudah pernah dijalankan, dan jangan import `sinta.sql`.

## Aturan yang bisa diubah

Jumlah minimal bimbingan, batas nilai lulus, dan ukuran PDF ada di `inc/config.php`.
Nilai akhir = rata-rata pembimbing 1, pembimbing 2, penguji 1, dan penguji 2.
