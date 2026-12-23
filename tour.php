<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'tour';
$judulHalaman = 'Virtual Tour 360° | ' . SITE_NAME;
$deskripsiHalaman = 'Virtual tour 360 derajat Museum Wayang Banyumas.';
$scenePreview = db_baris(
    'SELECT * FROM scene WHERE panorama IS NOT NULL AND panorama <> ? ORDER BY urutan ASC, id ASC LIMIT 1',
    's',
    ['']
);
$previewUrl = $scenePreview && $scenePreview['panorama']
    ? berkas_url($scenePreview['panorama'])
    : url('assets/images/museum-wayang-360.jpg');

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="tour-play-screen">
  <div class="tour-preview" style="--tour-preview-image:url('<?= e($previewUrl) ?>')">
    <a class="tour-play-button" href="<?= e(url('virtual.php')) ?>" aria-label="Mulai Virtual Tour 360 derajat">
      <span class="tour-play-icon" aria-hidden="true"></span>
    </a>
  </div>
</main>
<style>
  #konten.tour-play-screen {
    min-height: clamp(520px, calc(100dvh - 280px), 760px);
    margin: 0;
    padding: 0;
    display: grid;
    place-items: center;
  }

  .tour-preview {
    width: min(720px, 78%);
    aspect-ratio: 16 / 10;
    display: grid;
    place-items: center;
    position: relative;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,.72);
    border-radius: 19% / 24%;
    background:
      linear-gradient(rgba(16, 12, 8, .12), rgba(16, 12, 8, .12)),
      var(--tour-preview-image) center / cover no-repeat;
    box-shadow:
      inset 0 1px 1px rgba(255,255,255,.88),
      inset 0 0 0 2px rgba(170,220,244,.18),
      0 18px 50px rgba(0,0,0,.38),
      0 0 24px rgba(173,225,255,.24);
  }

  .tour-preview::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    background:
      linear-gradient(145deg, rgba(255,255,255,.28), transparent 34%, transparent 68%, rgba(130,200,230,.16));
    pointer-events: none;
  }

  .tour-preview::after {
    content: "";
    position: absolute;
    inset: 5px;
    border: 1px solid rgba(255,255,255,.34);
    border-radius: calc(19% - 2px) / calc(24% - 2px);
    box-shadow: inset 0 1px 8px rgba(255,255,255,.22);
    pointer-events: none;
  }

  .tour-preview {
    isolation: isolate;
  }

  .tour-play-button {
    position: relative;
    z-index: 2;
  }

  /* Main page backdrop remains visible around the smaller preview. */
  #konten.tour-play-screen {
    background:
      radial-gradient(circle at 50% 48%, rgba(255,255,255,.10), transparent 38%);
  }

  .tour-play-button {
    width: 108px;
    height: 108px;
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 50%;
    background:
      linear-gradient(145deg, rgba(255,255,255,.68) 0%, rgba(255,255,255,.18) 38%, rgba(90,150,180,.28) 62%, rgba(255,255,255,.42) 100%);
    background-color: rgba(117,170,198,.28);
    backdrop-filter: blur(18px) saturate(155%);
    -webkit-backdrop-filter: blur(18px) saturate(155%);
    box-shadow:
      inset 0 1px 1px rgba(255,255,255,.95),
      inset 0 -12px 24px rgba(35,92,132,.25),
      0 12px 36px rgba(0,0,0,.42),
      0 0 28px rgba(131,208,255,.32);
    color: #fff;
    text-decoration: none;
    overflow: hidden;
  }

  .tour-play-button::after {
    content: "";
    grid-area: 1 / 1;
    align-self: start;
    width: 78%;
    height: 34%;
    margin-top: 7px;
    border-radius: 50%;
    background: linear-gradient(180deg, rgba(255,255,255,.72), rgba(255,255,255,0));
    transform: rotate(-8deg);
    opacity: .9;
    pointer-events: none;
  }

  .tour-play-icon {
    grid-area: 1 / 1;
    display: block;
    width: 0;
    height: 0;
    margin-left: 9px;
    border-top: 17px solid transparent;
    border-bottom: 17px solid transparent;
    border-left: 27px solid #fff;
    filter: drop-shadow(0 1px 2px rgba(0,0,0,.55));
    z-index: 1;
  }

  .tour-play-button:hover {
    background:
      linear-gradient(145deg, rgba(255,255,255,.78) 0%, rgba(255,255,255,.24) 38%, rgba(76,172,224,.38) 62%, rgba(255,255,255,.48) 100%);
    box-shadow:
      inset 0 1px 1px rgba(255,255,255,.98),
      inset 0 -12px 24px rgba(35,92,132,.28),
      0 14px 42px rgba(0,0,0,.48),
      0 0 36px rgba(131,208,255,.48);
  }

  .tour-play-button:focus-visible {
    outline: 0;
  }

  @media (max-width: 600px) {
    #konten.tour-play-screen {
      min-height: 520px;
    }

    .tour-preview {
      width: calc(100% - 28px);
      aspect-ratio: 4 / 3;
      border-radius: 18% / 20%;
    }

    .tour-play-button {
      width: 88px;
      height: 88px;
    }
  }
</style>
<?php require __DIR__ . '/includes/footer.php'; ?>
