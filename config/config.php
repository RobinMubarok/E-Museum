<?php
declare(strict_types=1);

// Sesuaikan dengan server database Anda.
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'museum_wayang';

// Saat pemasangan, ubah ke true agar pesan error database tampil. Ubah ke false di server publik.
const MODE_DEBUG = true;

const SITE_NAME = 'Museum Wayang Banyumas';

// 'auto' mendeteksi subfolder secara otomatis. Isi manual jika perlu, misalnya '/museum-wayang' atau '' untuk root domain.
const BASE_URL = 'auto';

const UPLOAD_DIR = __DIR__ . '/../assets/uploads/';
const MAKS_UKURAN_BERKAS = 10 * 1024 * 1024;

const IZIN_GAMBAR = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

const IZIN_AUDIO = [
    'audio/mpeg' => 'mp3',
    'audio/ogg' => 'ogg',
    'audio/wav' => 'wav',
    'audio/x-wav' => 'wav',
    'audio/mp4' => 'm4a',
];

const BAGIAN_MUSEUM = [
    'profil' => 'Profil Museum',
    'sejarah' => 'Sejarah Museum',
    'program' => 'Program Museum',
    'wayang_banyumasan' => 'Wayang Banyumasan',
    'lokasi_jam' => 'Lokasi & Jam Kunjungan',
];

const PENGATURAN_TIKET_KONTAK = [
    'url_dolan' => 'Tautan Dolan Banyumas',
    'cp_nama' => 'Nama contact person rombongan',
    'cp_telp' => 'Telepon contact person rombongan',
    'tarif' => 'Tarif kunjungan',
    'jadwal' => 'Jadwal kunjungan',
    'alamat' => 'Alamat museum',
    'telp_umum' => 'Telepon umum',
    'email' => 'Email museum',
];
