# Museum Wayang Banyumas

Situs museum berbasis PHP murni dan mysqli, mengikuti Information Architecture (IA) yang sudah ditetapkan.

## Kebutuhan

- PHP 8.1 atau lebih baru, dengan ekstensi `mysqli`, `mbstring`, `fileinfo`, dan `session`
- MySQL 8 atau MariaDB 10.4 atau lebih baru
- Apache dengan `mod_rewrite` tidak diperlukan. Berkas `.htaccess` hanya dipakai untuk memblokir akses langsung ke `config/` dan ke PHP di dalam `assets/uploads/`.

## Pemasangan

1. Impor skema dan data awal:
   ```
   mysql -u root -p < database.sql
   ```
2. Sesuaikan `config/config.php` (host, user, sandi, nama database). Jika situs berada di subfolder, isi `BASE_URL`, misalnya `'/museum-wayang'`.
3. Buat akun pengelola dari terminal (tidak ada pendaftaran publik):
   ```
   php tools/buat-admin.php admin <sandi-minimal-8-karakter>
   ```
4. Pastikan folder `assets/uploads/` dapat ditulis oleh PHP.
5. Buka `/admin/login.php`, lalu lengkapi informasi museum, koleksi, area tur, dan tiket.

## Struktur IA

| Menu publik | Berkas |
|---|---|
| Beranda | `index.php` |
| Museum (Profil, Sejarah, Program, Wayang Banyumasan, Lokasi dan Jam) | `museum.php?p=...` |
| Koleksi (Semua, Jenis, Kategori, Detail) | `koleksi.php`, `koleksi-detail.php?id=` |
| Virtual Tour 360° (area, panorama, hotspot, navigasi antarruang) | `tour.php?scene=` |
| Tiket (personal diarahkan ke Dolan Banyumas, rombongan ke contact person) | `tiket.php` |
| Kontak | `kontak.php` |

| Menu pengelola | Berkas |
|---|---|
| Dashboard | `admin/index.php` |
| Informasi Museum dan gambar pendukung | `admin/info.php` |
| Koleksi (daftar, tambah, edit, arsip, hapus) | `admin/koleksi.php`, `admin/koleksi-form.php` |
| Virtual Tour (scene, panorama, hotspot) | `admin/tour.php` |
| Tiket dan Kontak, pesan masuk | `admin/tiket.php` |

## Penanda data yang belum tersedia

Konten yang belum diketahui sumbernya diberi penanda `[REAL DATA]` di `database.sql`, dan halaman publik menampilkan keterangan "belum diisi" alih-alih data karangan. Hal yang perlu dilengkapi pengelola:

- Program museum
- Lokasi lengkap, jam kunjungan, dan hari libur
- Karakteristik gaya Banyumasan
- Tautan resmi Dolan Banyumas, tarif, jadwal, dan contact person
- Foto, deskripsi, dan audio untuk setiap koleksi
- Panorama 360° untuk setiap area (disarankan gambar equirectangular rasio 2:1)

## Catatan desain

- Ornamen Art Nouveau berupa SVG (lengkung cambuk dan bingkai organik) dan tidak memakai gambar karya pihak lain.
- Gaya kaca cair (liquid glass) hanya diterapkan pada kontrol interaktif: tombol, tab, slider, dan pemutar audio. Kartu, panel, dan navigasi tetap solid agar hierarki tetap jelas.
- Pemutar audio menyediakan tombol putar atau jeda, geser posisi, dan volume.
- Panorama bisa digeser dengan mouse, sentuh, atau tombol panah.

## Keamanan

- Semua query memakai prepared statement mysqli.
- Setiap formulir POST memakai token CSRF.
- Sandi di-hash dengan `password_hash`.
- Unggahan diperiksa tipe MIME dan ukurannya di sisi server, lalu diberi nama acak.
- Berkas unggahan yang diganti atau dihapus ikut dibersihkan dari disk.
- Tautan Dolan Banyumas hanya menerima skema `http` atau `https`.
