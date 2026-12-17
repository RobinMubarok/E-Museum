(() => {
  'use strict';

  // Menu navigasi untuk layar kecil
  const tombolMenu = document.querySelector('.nav-toggle');
  const menu = document.getElementById('menu-utama');
  if (tombolMenu && menu) {
    tombolMenu.addEventListener('click', () => {
      const terbuka = tombolMenu.getAttribute('aria-expanded') === 'true';
      tombolMenu.setAttribute('aria-expanded', String(!terbuka));
      menu.classList.toggle('terbuka', !terbuka);
    });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && menu.classList.contains('terbuka')) {
        menu.classList.remove('terbuka');
        tombolMenu.setAttribute('aria-expanded', 'false');
        tombolMenu.focus();
      }
    });
  }

  // Pemutar audio
  const formatWaktu = (detik) => {
    if (!Number.isFinite(detik) || detik < 0) return '0:00';
    const menit = Math.floor(detik / 60);
    const sisa = Math.floor(detik % 60);
    return `${menit}:${String(sisa).padStart(2, '0')}`;
  };

  document.querySelectorAll('[data-pemutar]').forEach((wadah) => {
    const audio = wadah.querySelector('audio');
    const tombol = wadah.querySelector('.tombol-putar');
    const geser = wadah.querySelector('.geser-audio');
    const volume = wadah.querySelector('.geser-volume');
    const waktu = wadah.querySelector('.waktu');
    if (!audio || !tombol) return;

    const perbarui = () => {
      if (waktu) waktu.textContent = `${formatWaktu(audio.currentTime)} / ${formatWaktu(audio.duration)}`;
      if (geser && Number.isFinite(audio.duration) && audio.duration > 0) {
        geser.value = ((audio.currentTime / audio.duration) * 100).toFixed(1);
      }
    };

    tombol.addEventListener('click', () => {
      if (audio.paused) {
        audio.play().catch(() => { if (waktu) waktu.textContent = 'Audio tidak dapat diputar'; });
      } else {
        audio.pause();
      }
    });
    audio.addEventListener('play', () => { tombol.textContent = 'Jeda'; });
    audio.addEventListener('pause', () => { tombol.textContent = 'Putar'; });
    audio.addEventListener('ended', () => { tombol.textContent = 'Putar'; });
    audio.addEventListener('timeupdate', perbarui);
    audio.addEventListener('loadedmetadata', perbarui);
    audio.addEventListener('error', () => {
      if (waktu) waktu.textContent = 'Audio gagal dimuat';
      tombol.disabled = true;
    });
    if (geser) {
      geser.addEventListener('input', () => {
        if (Number.isFinite(audio.duration)) audio.currentTime = (Number(geser.value) / 100) * audio.duration;
      });
    }
    if (volume) {
      volume.addEventListener('input', () => { audio.volume = Number(volume.value); });
    }
  });

  // Panorama: geser dengan pointer atau tombol panah
  document.querySelectorAll('[data-pano]').forEach((tampilan) => {
    const dunia = tampilan.querySelector('.pano-dunia');
    if (!dunia) return;
    let posisi = 0;
    let titikMulai = null;
    let posisiAwal = 0;

    const batas = () => -(dunia.offsetWidth - tampilan.clientWidth);
    const atur = (x) => {
      posisi = Math.min(0, Math.max(batas(), x));
      dunia.style.transform = `translateX(${posisi}px)`;
    };

    tampilan.addEventListener('pointerdown', (ev) => {
      titikMulai = ev.clientX;
      posisiAwal = posisi;
      tampilan.classList.add('menggeser');
    });
    tampilan.addEventListener('pointermove', (ev) => {
      if (titikMulai === null) return;
      atur(posisiAwal + (ev.clientX - titikMulai));
    });
    const lepas = () => {
      titikMulai = null;
      tampilan.classList.remove('menggeser');
    };
    tampilan.addEventListener('pointerup', lepas);
    tampilan.addEventListener('pointercancel', lepas);
    tampilan.addEventListener('pointerleave', lepas);
    tampilan.addEventListener('keydown', (ev) => {
      if (ev.key === 'ArrowLeft') { atur(posisi + 40); ev.preventDefault(); }
      if (ev.key === 'ArrowRight') { atur(posisi - 40); ev.preventDefault(); }
    });
  });
})();
