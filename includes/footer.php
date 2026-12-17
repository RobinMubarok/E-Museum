<?php
declare(strict_types=1);
?>
</main>

<footer class="situs-footer">
  <div class="container footer-baris">
    <div>
      <p class="judul-footer"><?= e(SITE_NAME) ?></p>
      <p>Terletak di kompleks pusat pemerintahan lama Kabupaten Banyumas, Jawa Tengah.</p>
    </div>
    <p><a href="<?= e(url('admin/login.php')) ?>">Masuk pengelola</a></p>
  </div>
</footer>

<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
