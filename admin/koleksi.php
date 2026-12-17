<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_wajib_masuk();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('gagal', 'Sesi formulir berakhir. Silakan coba lagi.');
        alihkan('admin/koleksi.php');
    }
    $aksi = (string)($_POST['aksi'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'status' && $id > 0) {
        $status = ($_POST['status'] ?? '') === 'arsip' ? 'arsip' : 'aktif';
        $ok = db_ubah('UPDATE koleksi SET status = ? WHERE id = ?', 'si', [$status, $id]);
        flash_set($ok ? 'sukses' : 'gagal', $ok ? 'Status koleksi diperbarui.' : 'Status gagal diperbarui.');
    } elseif ($aksi === 'hapus' && $id > 0) {
        $baris = db_baris('SELECT foto, audio FROM koleksi WHERE id = ?', 'i', [$id]);
        if ($baris && db_ubah('DELETE FROM koleksi WHERE id = ?', 'i', [$id])) {
            hapus_berkas($baris['foto']);
            hapus_berkas($baris['audio']);
            flash_set('sukses', 'Koleksi dihapus permanen.');
        } else {
            flash_set('gagal', 'Koleksi gagal dihapus.');
        }
    }
    alihkan('admin/koleksi.php' . (($_GET['status'] ?? '') !== '' ? '?status=' . urlencode((string)$_GET['status']) : ''));
}

$filter = (string)($_GET['status'] ?? 'semua');
if (!in_array($filter, ['semua', 'aktif', 'arsip'], true)) {
    $filter = 'semua';
}
$daftar = $filter === 'semua'
    ? db_all('SELECT * FROM koleksi ORDER BY judul')
    : db_all('SELECT * FROM koleksi WHERE status = ? ORDER BY judul', 's', [$filter]);
$gagal = db_error();

admin_mulai('Koleksi', 'koleksi');
?>
<div class="aksi-baris" style="margin-bottom:20px">
  <a class="tombol-padat" href="<?= e(url('admin/koleksi-form.php')) ?>">Tambah koleksi</a>
</div>

<nav aria-label="Filter status koleksi">
  <ul class="tab-nav">
    <?php foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'arsip' => 'Arsip'] as $kunci => $label): ?>
      <li><a class="glass" href="<?= e(url('admin/koleksi.php' . ($kunci === 'semua' ? '' : '?status=' . $kunci))) ?>"<?= $kunci === $filter ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
</nav>

<?php if ($gagal): ?>
  <p class="notif notif-gagal" role="alert">Daftar koleksi belum dapat dimuat.</p>
<?php elseif (!$daftar): ?>
  <p class="keadaan-kosong">Belum ada koleksi pada filter ini. Tambahkan koleksi pertama melalui tombol di atas.</p>
<?php else: ?>
  <div class="tabel-wrap">
    <table class="tabel">
      <caption class="sr-only">Daftar koleksi museum</caption>
      <thead>
        <tr>
          <th scope="col">Foto</th>
          <th scope="col">Judul</th>
          <th scope="col">Jenis</th>
          <th scope="col">Kategori</th>
          <th scope="col">Status</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($daftar as $k): ?>
          <tr>
            <td>
              <?php if ($k['foto']): ?>
                <img class="thumb" src="<?= e(berkas_url($k['foto'])) ?>" width="72" height="54" alt="Foto <?= e($k['judul']) ?>" loading="lazy">
              <?php else: ?>
                <span class="meta">Tanpa foto</span>
              <?php endif; ?>
            </td>
            <td><?= e($k['judul']) ?></td>
            <td><?= e($k['jenis']) ?></td>
            <td><?= e($k['kategori']) ?></td>
            <td><?= $k['status'] === 'aktif' ? 'Aktif' : 'Arsip' ?></td>
            <td>
              <div class="aksi-baris">
                <a class="tombol-kecil" href="<?= e(url('admin/koleksi-form.php?id=' . (int)$k['id'])) ?>">Edit</a>
                <form method="post" action="<?= e(url('admin/koleksi.php' . ($filter === 'semua' ? '' : '?status=' . $filter))) ?>">
                  <?= csrf_isi() ?>
                  <input type="hidden" name="aksi" value="status">
                  <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                  <input type="hidden" name="status" value="<?= $k['status'] === 'aktif' ? 'arsip' : 'aktif' ?>">
                  <button type="submit" class="tombol-kecil"><?= $k['status'] === 'aktif' ? 'Arsipkan' : 'Aktifkan' ?></button>
                </form>
                <form method="post" action="<?= e(url('admin/koleksi.php' . ($filter === 'semua' ? '' : '?status=' . $filter))) ?>" onsubmit="return confirm('Hapus koleksi ini secara permanen?');">
                  <?= csrf_isi() ?>
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                  <button type="submit" class="tombol-kecil">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php admin_selesai(); ?>
