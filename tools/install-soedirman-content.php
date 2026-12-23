<?php
declare(strict_types=1);

/*
 * Importer koleksi tematik diorama Jenderal Soedirman untuk situs Museum Wayang Banyumas.
 * Jalankan hanya dari terminal Laragon pada root project E-Museum.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Installer hanya boleh dijalankan dari terminal.\n"); }
$rootInput = $argv[1] ?? dirname(__DIR__);
$root = realpath($rootInput);
if ($root === false || !is_file($root . '/index.php') || !is_file($root . '/database.sql')) {
    fwrite(STDERR, "Root project E-Museum tidak dikenali: {$rootInput}\n"); exit(1);
}

$required = [
 'includes/db.php','config/config.php','tools/install-emuseum-enhancement.php',
 'content/soedirman-collections.json','assets/images/museum-wayang-360.jpg',
 'assets/css/emuseum-enhancements.css','assets/js/panorama-360.js'
];
foreach ($required as $rel) if (!is_file($root.'/'.$rel)) { fwrite(STDERR,"File paket hilang: {$rel}\n"); exit(1); }

// Pasang viewer 360° dan logo tahap sebelumnya. Installer ini idempotent.
require $root . '/tools/install-emuseum-enhancement.php';
require_once $root . '/includes/db.php';
$db = db();

$manifest = json_decode((string)file_get_contents($root.'/content/soedirman-collections.json'), true, 512, JSON_THROW_ON_ERROR);

function soedirman_backup(string $root, string $rel): void {
    $path=$root.'/'.$rel; $bak=$path.'.bak-soedirman-20261223';
    if (is_file($path) && !is_file($bak) && !copy($path,$bak)) throw new RuntimeException("Gagal membuat backup {$rel}");
}
function soedirman_patch(string $root, string $rel, array $pairs): void {
    $path=$root.'/'.$rel; $content=file_get_contents($path);
    if ($content===false) throw new RuntimeException("Gagal membaca {$rel}");
    $changed=false;
    foreach ($pairs as $old=>$new) {
        if (strpos($content,$new)!==false) continue; // already patched
        $count=substr_count($content,$old);
        if ($count!==1) throw new RuntimeException("Pola patch pada {$rel} harus tepat satu, ditemukan {$count}: ".substr($old,0,100));
        $content=str_replace($old,$new,$content); $changed=true;
    }
    if ($changed) { soedirman_backup($root,$rel); if(file_put_contents($path,$content)===false) throw new RuntimeException("Gagal menulis {$rel}"); }
}
function soedirman_copy_asset(string $root, string $sourceRel, string $targetRel): void {
    $src=$root.'/'.$sourceRel; $dst=$root.'/assets/uploads/'.$targetRel;
    if (!is_file($src)) throw new RuntimeException("Aset sumber tidak ditemukan: {$sourceRel}");
    $dir=dirname($dst); if(!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new RuntimeException("Tidak bisa membuat {$dir}");
    if (!is_file($dst) || md5_file($dst)!==md5_file($src)) if(!copy($src,$dst)) throw new RuntimeException("Gagal menyalin {$targetRel}");
}

try {
    // Pertahankan identitas dan UI/UX Museum Wayang Banyumas.
    // Materi Soedirman dimasukkan sebagai koleksi/pameran tematik, bukan rebranding situs.
    // Jangan mengubah SITE_NAME, navigasi, halaman profil, tiket, atau kontak.

    // Ubah hanya pengantar virtual tour agar menjelaskan pameran diorama Soedirman.
    soedirman_patch($root,'tour.php',[
      'Tur virtual 360 derajat Museum Wayang Banyumas dengan titik informasi dan audio pemandu.'=>'Tur virtual 360 derajat ruang pamer diorama Jenderal Soedirman dalam koleksi pameran khusus Museum Wayang Banyumas.'
    ]);

    // Copy optimized assets into the existing upload convention.
    soedirman_copy_asset($root,'assets/images/museum-wayang-360.jpg',$manifest['scene']['target_file']);
    foreach ($manifest['collections'] as $item) soedirman_copy_asset($root,$item['asset'],$item['target_file']);

    // Reuse the existing schema: no destructive database reset and no new required columns.
    $stmtFind=$db->prepare('SELECT id FROM koleksi WHERE foto = ? LIMIT 1');
    $stmtUpdate=$db->prepare('UPDATE koleksi SET judul=?, jenis=?, kategori=?, deskripsi=?, karakteristik=?, filosofi=?, status=\'aktif\' WHERE id=?');
    $stmtInsert=$db->prepare('INSERT INTO koleksi (judul,jenis,kategori,deskripsi,karakteristik,filosofi,foto,status) VALUES (?,?,?,?,?,?,?,\'aktif\')');
    $imported=0; $updated=0;
    foreach ($manifest['collections'] as $item) {
        $foto=$item['target_file'];
        $stmtFind->bind_param('s',$foto); $stmtFind->execute(); $found=$stmtFind->get_result()->fetch_assoc();
        if ($found) {
            $id=(int)$found['id'];
            $stmtUpdate->bind_param('ssssssi',$item['title'],$item['jenis'],$item['kategori'],$item['deskripsi'],$item['karakteristik'],$item['filosofi'],$id);
            $stmtUpdate->execute(); $updated++;
        } else {
            $stmtInsert->bind_param('sssssss',$item['title'],$item['jenis'],$item['kategori'],$item['deskripsi'],$item['karakteristik'],$item['filosofi'],$foto);
            $stmtInsert->execute(); $imported++;
        }
    }

    // Upsert the single real panorama scene supplied by the user.
    $scene=$manifest['scene']; $pano=$scene['target_file'];
    $findScene=$db->prepare('SELECT id FROM scene WHERE slug=? LIMIT 1');
    $findScene->bind_param('s',$scene['slug']); $findScene->execute(); $existing=$findScene->get_result()->fetch_assoc();
    if ($existing) {
        $sceneId=(int)$existing['id'];
        $upScene=$db->prepare('UPDATE scene SET judul=?, panorama=?, urutan=1 WHERE id=?');
        $upScene->bind_param('ssi',$scene['title'],$pano,$sceneId); $upScene->execute();
    } else {
        $insScene=$db->prepare('INSERT INTO scene (judul,slug,panorama,urutan) VALUES (?,?,?,1)');
        $insScene->bind_param('sss',$scene['title'],$scene['slug'],$pano); $insScene->execute(); $sceneId=(int)$db->insert_id;
    }
    $introTitle='Pengantar Ruang Pamer'; $introText=$scene['description'];
    $findHot=$db->prepare('SELECT id FROM hotspot WHERE scene_id=? AND judul=? LIMIT 1');
    $findHot->bind_param('is',$sceneId,$introTitle); $findHot->execute(); $existingHot=$findHot->get_result()->fetch_assoc();
    if ($existingHot) {
        $hotId=(int)$existingHot['id']; $upHot=$db->prepare('UPDATE hotspot SET deskripsi=?, tipe=\'info\', posisi_x=50, posisi_y=50 WHERE id=?');
        $upHot->bind_param('si',$introText,$hotId); $upHot->execute();
    } else {
        $insHot=$db->prepare('INSERT INTO hotspot (scene_id,judul,deskripsi,tipe,posisi_x,posisi_y) VALUES (?,?,?,\'info\',50,50)');
        $insHot->bind_param('iss',$sceneId,$introTitle,$introText); $insHot->execute();
    }

    // Remove only untouched seed placeholders; retain any area with uploaded panorama or hotspot.
    $db->query("DELETE s FROM scene s WHERE s.slug IN ('area-pamer-1','area-pamer-2','area-pamer-3') AND (s.panorama IS NULL OR s.panorama='') AND NOT EXISTS (SELECT 1 FROM hotspot h WHERE h.scene_id=s.id)");

    // Informasi profil, sejarah museum, program, lokasi, tiket, dan kontak tidak diubah.
    // Materi Soedirman hanya ditambahkan sebagai koleksi tematik dan scene virtual tour.

    echo "\nIMPORT KONTEN SOEDIRMAN SELESAI\n";
    echo "Koleksi baru: {$imported}\nKoleksi diperbarui (berdasarkan path foto): {$updated}\n";
    echo "Scene 360: {$scene['title']} (ID {$sceneId})\n";
    echo "Hotspot pengantar ruang dibuat/diperbarui.\n";
    echo "Scene default kosong yang belum dipakai dibersihkan; scene lain dipertahankan.\n";
    echo "Identitas Museum Wayang Banyumas, profil, tiket, dan kontak tetap dipertahankan.\n";
    echo "Periksa izin publikasi foto dan lakukan uji WebGL di browser lokal.\n";
} catch (Throwable $e) {
    fwrite(STDERR,"IMPORT GAGAL: ".$e->getMessage()."\n");
    fwrite(STDERR,"Backup file yang sudah diubah memakai akhiran .bak-soedirman-20261223 atau .bak-emuseum-20261223. Periksa database sebelum mencoba ulang.\n");
    exit(1);
}
